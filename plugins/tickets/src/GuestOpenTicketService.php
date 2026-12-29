<?php

namespace Plugins\Tickets;

use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\PhoneVerificationPinService;
use App\Core\Accounts\ProfileMatchAttempt;
use App\Core\Accounts\User;
use App\Core\BotProtection\BotProtection;
use App\Core\Settings\GeneralSettings;
use App\Rules\NotStaffEmail;
use App\Services\AuditLogger;
use App\Services\AuthorizationAccountSynchronizer;
use App\Services\ProfileLinkService;
use App\Services\ProfileMatchAttemptService;
use App\Services\ProfileMatchingService;
use App\Services\ProfileMatchSuggestionService;
use App\Services\TemporaryPasswordService;
use App\Support\ClientIdentityRules;
use App\Support\PersonName;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Plugins\Tickets\Http\Controllers\TicketController;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Notifications\GuestOpenTicketConfirmNotification;
use Plugins\Tickets\Notifications\GuestOpenTicketWelcomeNotification;
use Plugins\Tickets\TicketPushKind;

/**
 * Guest /open-a-ticket submit: create account+profile+ticket, or draft for existing email (#967–#972).
 */
final class GuestOpenTicketService
{
    public const RATE_MAX_PER_HOUR = 5;

    public const DRAFT_TTL_DAYS = 7;

    public const UNCLAIMED_DAYS = 30;

    public const CONSENT_METHOD = 'guest-open-ticket';

    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly TicketCategoryResolver $categories,
        private readonly TicketStakeholderNotifier $notifier,
        private readonly TemporaryPasswordService $temporaryPasswords,
        private readonly AuthorizationAccountSynchronizer $accounts,
        private readonly PhoneVerificationPinService $pins,
        private readonly AccountClassifier $classifier,
        private readonly ProfileMatchingService $matcher,
        private readonly ProfileLinkService $links,
        private readonly ProfileMatchSuggestionService $suggestions,
        private readonly ProfileMatchAttemptService $matchAttempts,
        private readonly GeneralSettings $general,
        private readonly BotProtection $botProtection,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{outcome: 'created'|'existing'|'registration_closed', ticket: SupportTicket, user?: User}
     */
    public function submit(Request $request, array $serviceKeys): array
    {
        $this->botProtection->check($request, BotProtection::TICKET);
        $this->assertNotRateLimited($request);

        $validated = $this->validateGuest($request, $serviceKeys);
        $email = strtolower(trim($validated['email']));

        if (NotStaffEmail::isStaffDomain($email)) {
            throw ValidationException::withMessages([
                'email' => __('tickets::public.validation.staff_email'),
            ]);
        }

        $existing = User::query()
            ->where('email', $email)
            ->where('identity_type', User::IDENTITY_LOCAL)
            ->first();

        if ($existing !== null) {
            if ($this->classifier->isStaffSide($existing)) {
                throw ValidationException::withMessages([
                    'email' => __('tickets::public.validation.staff_email'),
                ]);
            }

            $ticket = $this->createDraftForExisting($validated, $existing);
            $this->hitRateLimits($request, $email);

            return ['outcome' => 'existing', 'ticket' => $ticket];
        }

        if (! $this->general->registrationOpen()) {
            throw ValidationException::withMessages([
                'email' => __('tickets::public.validation.registration_closed'),
            ]);
        }

        $created = $this->createAccountTicketAndProfile($validated, $request);
        $this->hitRateLimits($request, $email);

        return [
            'outcome' => 'created',
            'ticket' => $created['ticket'],
            'user' => $created['user'],
        ];
    }

    /**
     * Attach a draft ticket to the signed-in holder after they follow the confirm link (#968).
     */
    public function confirmDraft(SupportTicket $ticket, User $user, string $plainToken): SupportTicket
    {
        if ($ticket->status !== 'draft') {
            throw ValidationException::withMessages([
                'ticket' => __('tickets::public.confirm.invalid'),
            ]);
        }

        if ((int) $ticket->pending_owner_user_id !== (int) $user->id) {
            throw ValidationException::withMessages([
                'ticket' => __('tickets::public.confirm.wrong_account'),
            ]);
        }

        if ($ticket->guest_confirm_expires_at === null || $ticket->guest_confirm_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'ticket' => __('tickets::public.confirm.expired'),
            ]);
        }

        $hash = is_string($ticket->guest_confirm_token_hash) ? $ticket->guest_confirm_token_hash : '';
        if ($hash === '' || ! hash_equals($hash, hash('sha256', $plainToken))) {
            throw ValidationException::withMessages([
                'ticket' => __('tickets::public.confirm.invalid'),
            ]);
        }

        return DB::transaction(function () use ($ticket, $user): SupportTicket {
            $ticket->forceFill([
                'user_id' => $user->id,
                'pending_owner_user_id' => null,
                'guest_confirm_token_hash' => null,
                'guest_confirm_expires_at' => null,
                'status' => 'open',
                'guest_email_verified_at' => now(),
            ])->save();

            $ticket->messages()->create([
                'user_id' => $user->id,
                'message' => 'Ticket confirmed by account holder.',
                'is_staff_note' => false,
            ]);

            $service = $this->ticketServices->for($ticket->sub_core_key);
            $this->notifier->notify(
                $ticket,
                $user,
                'created',
                attachmentCount: 0,
                pushKind: TicketPushKind::CREATED,
            );
            $this->audit->record("{$service->auditPrefix}.guest_draft_confirmed", $user, $ticket, [
                'sub_core_key' => $ticket->sub_core_key,
            ]);

            return $ticket->fresh();
        });
    }

    public function pruneExpiredDrafts(): int
    {
        $query = SupportTicket::query()
            ->where('status', 'draft')
            ->where(function ($q): void {
                $q->whereNull('guest_confirm_expires_at')
                    ->orWhere('guest_confirm_expires_at', '<', now());
            });

        $count = 0;
        $query->orderBy('id')->chunkById(100, function ($tickets) use (&$count): void {
            foreach ($tickets as $ticket) {
                $this->audit->record('tickets.guest_draft_expired', null, $ticket, [
                    'sub_core_key' => $ticket->sub_core_key,
                ]);
                $ticket->delete();
                $count++;
            }
        });

        return $count;
    }

    public function flagUnclaimedInvitedAccounts(): int
    {
        $threshold = now()->subDays(self::UNCLAIMED_DAYS);
        $flagged = 0;

        User::query()
            ->where('identity_type', User::IDENTITY_LOCAL)
            ->where('account_state', User::ACCOUNT_STATE_INVITED)
            ->where('must_change_password', true)
            ->whereNull('invited_unclaimed_flagged_at')
            ->where('created_at', '<=', $threshold)
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$flagged): void {
                foreach ($users as $user) {
                    $user->forceFill(['invited_unclaimed_flagged_at' => now()])->save();
                    $this->audit->record('account.invited_unclaimed_flagged', null, $user, [
                        'target_user_id' => $user->id,
                        'days' => self::UNCLAIMED_DAYS,
                    ]);
                    $flagged++;
                }
            });

        return $flagged;
    }

    /**
     * @param  list<string>  $serviceKeys
     * @return array<string, mixed>
     */
    private function validateGuest(Request $request, array $serviceKeys): array
    {
        $rules = array_merge(
            ClientIdentityRules::nameAndDobRules(),
            ClientIdentityRules::addressAndMobileRules(),
            [
                'email' => ['required', 'string', 'email', 'max:255'],
                'service' => ['required', 'string', Rule::in($serviceKeys)],
                'service_area' => ['required', 'string'],
                'subject' => ['required', 'string', 'max:255'],
                'priority' => ['required', Rule::in(TicketController::PUBLIC_CREATE_PRIORITIES)],
                'description' => ['required', 'string'],
                'registration_consent' => ['accepted'],
                'sub_category' => ['nullable', 'string', 'max:64'],
                'affected_website_key' => ['nullable', 'string', 'max:64'],
            ],
        );

        $validated = $request->validate($rules, array_merge(ClientIdentityRules::messages(), [
            'registration_consent.accepted' => __('tickets::public.validation.consent_required'),
            'email.required' => __('tickets::public.validation.email_required'),
        ]));

        $validated['date_of_birth'] = ClientIdentityRules::normaliseDateOfBirth($validated['date_of_birth']);
        $service = $validated['service'];
        $ticketService = $this->ticketServices->for($service);

        if (! in_array($validated['service_area'], $ticketService->serviceAreas, true)) {
            throw ValidationException::withMessages([
                'service_area' => __('tickets::public.validation.service_area_invalid'),
            ]);
        }

        if ($service === 'apes-cic') {
            $category = $this->categories->validateSelection(
                $service,
                $validated['service_area'],
                $validated['sub_category'] ?? 'general',
                $validated['affected_website_key'] ?? null,
            );
            $validated = array_merge($validated, $category);
        } else {
            $validated['sub_category'] = null;
            $validated['affected_website_key'] = null;
        }

        return $validated;
    }

    private function assertNotRateLimited(Request $request): void
    {
        $ip = (string) $request->ip();
        $email = strtolower(trim((string) $request->input('email', '')));

        if (RateLimiter::tooManyAttempts('guest-open-ticket:ip:'.$ip, self::RATE_MAX_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => __('tickets::public.validation.rate_limited'),
            ]);
        }

        if ($email !== ''
            && RateLimiter::tooManyAttempts('guest-open-ticket:email:'.hash('sha256', $email), self::RATE_MAX_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => __('tickets::public.validation.rate_limited'),
            ]);
        }
    }

    private function hitRateLimits(Request $request, string $email): void
    {
        RateLimiter::hit('guest-open-ticket:ip:'.(string) $request->ip(), 3600);
        if ($email !== '') {
            RateLimiter::hit('guest-open-ticket:email:'.hash('sha256', $email), 3600);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createDraftForExisting(array $validated, User $holder): SupportTicket
    {
        $plain = Str::random(64);
        $policyVersion = (string) config('myapes.consent.policy_version');

        $ticket = DB::transaction(function () use ($validated, $holder, $plain, $policyVersion): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'service_area' => $validated['service_area'],
                'sub_category' => $validated['sub_category'] ?? null,
                'affected_website_key' => $validated['affected_website_key'] ?? null,
                'subject' => $validated['subject'],
                'priority' => $validated['priority'],
                'description' => $validated['description'],
                'sub_core_key' => $validated['service'],
                'user_id' => null,
                'pending_owner_user_id' => $holder->id,
                'guest_name' => PersonName::display($validated['first_name'], $validated['last_name']),
                'guest_email' => strtolower(trim($validated['email'])),
                'guest_consent_method' => self::CONSENT_METHOD,
                'guest_consent_policy_version' => $policyVersion,
                'guest_consented_at' => now(),
                'guest_confirm_token_hash' => hash('sha256', $plain),
                'guest_confirm_expires_at' => now()->addDays(self::DRAFT_TTL_DAYS),
                'status' => 'draft',
            ]);

            $service = $this->ticketServices->for($validated['service']);
            $this->audit->record("{$service->auditPrefix}.guest_draft_created", null, $ticket, [
                'pending_owner_user_id' => $holder->id,
                'sub_core_key' => $ticket->sub_core_key,
            ]);

            return $ticket;
        });

        $holder->notify(new GuestOpenTicketConfirmNotification($ticket, $plain));

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{user: User, ticket: SupportTicket}
     */
    private function createAccountTicketAndProfile(array $validated, Request $request): array
    {
        $policyVersion = (string) config('myapes.consent.policy_version');
        $displayName = PersonName::display($validated['first_name'], $validated['last_name']);

        $result = DB::transaction(function () use ($validated, $displayName, $policyVersion): array {
            $user = $this->createInvitedAccount($validated, $policyVersion, now());

            $ticket = SupportTicket::query()->create([
                'service_area' => $validated['service_area'],
                'sub_category' => $validated['sub_category'] ?? null,
                'affected_website_key' => $validated['affected_website_key'] ?? null,
                'subject' => $validated['subject'],
                'priority' => $validated['priority'],
                'description' => $validated['description'],
                'sub_core_key' => $validated['service'],
                'user_id' => $user->id,
                'guest_name' => $displayName,
                'guest_email' => strtolower(trim($validated['email'])),
                'guest_email_verified_at' => now(),
                'guest_consent_method' => self::CONSENT_METHOD,
                'guest_consent_policy_version' => $policyVersion,
                'guest_consented_at' => now(),
                'status' => 'open',
            ]);

            $ticket->messages()->create([
                'user_id' => $user->id,
                'message' => 'Ticket created.',
                'is_staff_note' => false,
            ]);

            $service = $this->ticketServices->for($validated['service']);
            $this->audit->record('auth.guest_open_ticket_account_created', null, $user, [
                'target_user_id' => $user->id,
                'ticket_id' => $ticket->id,
                'consent_policy_version' => $policyVersion,
            ]);
            $this->audit->record("{$service->auditPrefix}.created", $user, $ticket, [
                'service_area' => $ticket->service_area,
                'sub_category' => $ticket->sub_category,
                'priority' => $ticket->priority,
                'sub_core_key' => $ticket->sub_core_key,
                'module_key' => 'tickets',
                'via' => 'guest_open_ticket',
            ]);

            return ['user' => $user, 'ticket' => $ticket];
        });

        /** @var User $user */
        $user = $result['user'];
        /** @var SupportTicket $ticket */
        $ticket = $result['ticket'];

        $this->welcomeInvitedAccount($user, $ticket, $validated, $request->ip());
        $this->notifier->notify(
            $ticket,
            $user,
            'created',
            attachmentCount: 0,
            pushKind: TicketPushKind::CREATED,
        );

        return ['user' => $user->fresh(['profile']), 'ticket' => $ticket];
    }

    /**
     * Create an invited Public Account and its profile. Call inside a transaction.
     *
     * @param  array<string, mixed>  $validated
     */
    public function createInvitedAccount(array $validated, string $policyVersion, CarbonInterface $consentedAt): User
    {
        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $user = new User([
            'name' => PersonName::display($validated['first_name'], $validated['last_name']),
            'username' => $this->temporaryPasswords->generateUsername(
                $validated['first_name'],
                $validated['last_name'],
            ),
            'email' => strtolower(trim($validated['email'])),
            'password' => Str::password(32),
            'identity_type' => User::IDENTITY_LOCAL,
            'account_state' => User::ACCOUNT_STATE_INVITED,
            'email_verified_at' => now(),
        ]);
        $user->registration_consented_at = $consentedAt;
        $user->registration_consent_policy_version = mb_substr($policyVersion, 0, 32);
        $user->save();

        $this->accounts->grantPublicBaseline($user);
        $user->contactPreference()->create([]);
        $user->profile()->create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'date_of_birth' => $validated['date_of_birth'],
            'address_line_1' => $validated['address_line_1'],
            'address_line_2' => $validated['address_line_2'] ?? null,
            'town_city' => $validated['town_city'],
            'county' => $validated['county'] ?? null,
            'postcode' => $validated['postcode'],
            'mobile_number' => $validated['mobile_number'],
            'phone' => $validated['mobile_number'],
        ]);
        $this->pins->set($user, $pin);

        return $user;
    }

    /**
     * Match the new profile and email sign-in details. Call after the transaction commits.
     *
     * @param  array<string, mixed>  $validated
     */
    public function welcomeInvitedAccount(User $user, SupportTicket $ticket, array $validated, ?string $ip): void
    {
        $this->runMatching($user, $validated, $ip);
        $plain = $this->temporaryPasswords->issue($user, null, 'temporary_password.issued');
        $user->notify(new GuestOpenTicketWelcomeNotification($plain, $ticket));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function runMatching(User $user, array $validated, ?string $ip): void
    {
        $input = $this->matcher->normaliseInput([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'date_of_birth' => $validated['date_of_birth'],
            'postcode' => $validated['postcode'],
            'address_line_1' => $validated['address_line_1'],
            'email' => $validated['email'],
            'mobile_number' => $validated['mobile_number'],
        ]);

        $exact = $this->matcher->findExact($input, $user->id);
        if ($exact !== null) {
            $this->links->link($user, $exact->user, $user, 'guest_open_ticket');
            $this->matchAttempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_EXACT);

            return;
        }

        $partials = $this->matcher->findPartial($input, $user->id);
        if ($partials->isNotEmpty()) {
            $this->suggestions->suggestPartials($user, $partials);
            $this->matchAttempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_PARTIAL);

            return;
        }

        $this->matchAttempts->record($user, $ip, ProfileMatchAttempt::OUTCOME_NONE);
    }
}

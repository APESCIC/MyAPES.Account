<?php

namespace Plugins\Tickets\Embed;

use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\User;
use App\Core\Settings\GeneralSettings;
use App\Rules\NotStaffEmail;
use App\Services\AuditLogger;
use App\Support\ClientIdentityRules;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Plugins\Tickets\GuestOpenTicketService;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Models\TicketEmbedVerification;
use Plugins\Tickets\Notifications\GuestTicketConfirmationNotification;
use Plugins\Tickets\TicketCategoryResolver;
use Plugins\Tickets\TicketServiceConfiguration;
use Plugins\Tickets\TicketStakeholderNotifier;

/**
 * Creates unverified guest embed tickets and completes ownership after email verify (#688, #691, #1157).
 */
final class GuestTicketCreator
{
    public const CONSENT_METHOD = 'embed-guest';

    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly TicketCategoryResolver $categories,
        private readonly TicketStakeholderNotifier $notifier,
        private readonly AccountClassifier $accounts,
        private readonly GeneralSettings $general,
        private readonly GuestOpenTicketService $guestOpen,
    ) {}

    public function registrationOpen(): bool
    {
        return $this->general->registrationOpen();
    }

    public function refuseStaffEmail(string $email): void
    {
        $existing = $this->findByEmail($email);

        if (NotStaffEmail::isStaffDomain($email) || ($existing !== null && $this->isStaff($existing))) {
            throw ValidationException::withMessages([
                'email' => __('tickets::embed.validation.staff_email'),
            ]);
        }
    }

    /**
     * @param  array{name: string, email: string, service: string, service_area: string, subject: string, details: string, profile?: array<string, mixed>, priority?: string, sub_category?: string|null, affected_website_key?: string|null, source_origin?: string, source_website?: string}  $data
     */
    public function createUnverified(
        TicketEmbedForm $form,
        array $data,
        AuditLogger $auditLogger,
    ): SupportTicket {
        $this->refuseStaffEmail($data['email']);

        $service = $data['service'];
        abort_unless($form->allowsService($service), 404);
        $ticketService = $this->ticketServices->for($service);

        $categoryFields = [
            'service_area' => $data['service_area'],
            'sub_category' => null,
            'affected_website_key' => null,
        ];

        if ($service === 'apes-cic') {
            $categoryFields = $this->categories->validateSelection(
                $service,
                $data['service_area'],
                $data['sub_category'] ?? 'general',
                $data['affected_website_key'] ?? null,
            );
        }

        $policyVersion = (string) ($form->policy_version ?? config('myapes.consent.policy_version'));

        $pending = null;
        $details = $data['details'];
        if (isset($data['profile'])) {
            $profile = Arr::only($data['profile'], [
                'first_name', 'last_name', 'date_of_birth', 'mobile_number',
                'address_line_1', 'address_line_2', 'town_city', 'county', 'postcode',
            ]);

            if ($this->registrationOpen()) {
                $pending = array_merge($profile, [
                    'date_of_birth' => ClientIdentityRules::normaliseDateOfBirth($profile['date_of_birth']),
                ]);
            } else {
                $details = $this->withContact($details, $profile);
            }
        }

        return DB::transaction(function () use ($form, $data, $details, $pending, $service, $categoryFields, $policyVersion, $ticketService, $auditLogger): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'service_area' => $categoryFields['service_area'],
                'sub_category' => $categoryFields['sub_category'],
                'affected_website_key' => $categoryFields['affected_website_key'],
                'subject' => $data['subject'],
                'priority' => $data['priority'] ?? 'medium',
                'description' => $details,
                'sub_core_key' => $service,
                'user_id' => null,
                'guest_name' => $data['name'],
                'guest_email' => strtolower(trim($data['email'])),
                'guest_email_verified_at' => null,
                'embed_form_id' => $form->id,
                'staff_notified_at' => null,
                'guest_consent_method' => self::CONSENT_METHOD,
                'guest_consent_policy_version' => $policyVersion,
                'guest_consented_at' => now(),
                'embed_source_origin' => ($data['source_origin'] ?? '') !== '' ? $data['source_origin'] : null,
                'embed_source_website' => ($data['source_website'] ?? '') !== '' ? $data['source_website'] : null,
                'status' => 'open',
            ]);

            $plain = Str::random(64);
            TicketEmbedVerification::query()->create([
                'support_ticket_id' => $ticket->id,
                'token_hash' => hash('sha256', $plain),
                'pending_profile' => $pending,
                'expires_at' => now()->addDays(7),
            ]);

            $auditLogger->record("{$ticketService->auditPrefix}.embed_created", null, $ticket, [
                'embed_form_id' => $form->id,
                'guest_email_domain' => Str::after($ticket->guest_email, '@'),
            ]);

            Notification::route('mail', $ticket->guest_email)
                ->notify(new GuestTicketConfirmationNotification($ticket, $plain, verified: false));

            return $ticket;
        });
    }

    public function verifyEmail(string $plainToken, AuditLogger $auditLogger, ?string $ip = null): SupportTicket
    {
        $hash = hash('sha256', $plainToken);
        $verification = TicketEmbedVerification::query()
            ->where('token_hash', $hash)
            ->first();

        abort_unless($verification !== null && $verification->isValid(), 404);

        $result = DB::transaction(function () use ($verification, $auditLogger): array {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($verification->support_ticket_id);
            abort_unless($ticket->guest_email_verified_at === null, 410);

            $verification->refresh();
            $email = strtolower((string) $ticket->guest_email);
            $pending = $verification->pending_profile;
            if (is_array($pending)) {
                $pending['email'] = $email;
            }

            $existing = $this->findByEmail($email);
            $matched = $existing !== null && ! $this->isStaff($existing) ? $existing : null;
            $created = null;

            if ($existing === null && $ticket->user_id === null && is_array($pending)
                && $this->registrationOpen() && ! NotStaffEmail::isStaffDomain($email)) {
                try {
                    $created = DB::transaction(fn (): User => $this->guestOpen->createInvitedAccount(
                        $pending,
                        (string) $ticket->guest_consent_policy_version,
                        $ticket->guest_consented_at ?? now(),
                    ));
                } catch (UniqueConstraintViolationException $exception) {
                    $existing = User::query()->where('email', $email)->lockForUpdate()->first();
                    if ($existing === null) {
                        throw $exception;
                    }
                    $matched = $this->isStaff($existing) ? null : $existing;
                }
            }

            $alreadyOwned = $ticket->user_id !== null;
            $owner = $alreadyOwned ? $ticket->user : ($created ?? $matched);
            $ticket->forceFill([
                'guest_email_verified_at' => now(),
                'user_id' => $owner?->id,
            ]);

            if ($owner === null && is_array($pending)) {
                $born = $pending['date_of_birth'] ?? '';
                $ticket->description = $this->withContact((string) $ticket->description, array_merge($pending, [
                    'date_of_birth' => $born !== '' ? Carbon::parse($born)->format('d/m/Y') : '',
                ]));
            }
            $ticket->save();

            if ($owner !== null && ! $alreadyOwned) {
                $context = [
                    'target_user_id' => $owner->id,
                    'ticket_id' => $ticket->id,
                    'embed_form_id' => $ticket->embed_form_id,
                    'consent_policy_version' => $ticket->guest_consent_policy_version,
                ];
                if ($created !== null) {
                    $auditLogger->record('auth.embed_account_created', null, $created, $context);
                }
                $auditLogger->record('tickets.embed_linked', $owner, $ticket, $context);
            }

            if ($created !== null) {
                $ticket->messages()->create([
                    'user_id' => $created->id,
                    'message' => 'Ticket created.',
                    'is_staff_note' => false,
                ]);
            }

            $verification->forceFill(['consumed_at' => now(), 'pending_profile' => null])->save();

            if ($ticket->staff_notified_at === null) {
                $this->notifier->notifyStaffOfVerifiedGuest($ticket->refresh());
                $ticket->forceFill(['staff_notified_at' => now()])->save();
            }

            $auditLogger->record('tickets.embed_verified', $owner, $ticket, [
                'matched_user' => $matched !== null,
            ]);

            if ($created === null) {
                Notification::route('mail', (string) $ticket->guest_email)
                    ->notify(new GuestTicketConfirmationNotification($ticket, null, verified: true));
            }

            return ['ticket' => $ticket->refresh(), 'created' => $created, 'profile' => $pending];
        });

        if ($result['created'] !== null) {
            $this->guestOpen->welcomeInvitedAccount($result['created'], $result['ticket'], $result['profile'], $ip);
        }

        return $result['ticket']->refresh();
    }

    public function clearExpiredProfiles(): int
    {
        return TicketEmbedVerification::query()
            ->whereNotNull('pending_profile')
            ->where(function ($query): void {
                $query->whereNotNull('consumed_at')
                    ->orWhere('expires_at', '<=', now());
            })
            ->update(['pending_profile' => null]);
    }

    private function findByEmail(string $email): ?User
    {
        return User::query()->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])->first();
    }

    private function isStaff(User $user): bool
    {
        return $this->accounts->isStaffSide($user) || NotStaffEmail::isStaffDomain((string) $user->email);
    }

    /**
     * Keep the guest identity on the ticket when no account will hold it.
     *
     * @param  array<string, mixed>  $profile
     */
    private function withContact(string $details, array $profile): string
    {
        $address = implode(', ', array_values(array_filter([
            $profile['address_line_1'] ?? null,
            $profile['address_line_2'] ?? null,
            $profile['town_city'] ?? null,
            $profile['county'] ?? null,
            $profile['postcode'] ?? null,
        ], static fn (mixed $part): bool => is_string($part) && trim($part) !== '')));

        $contact = implode("\n", array_filter([
            'Date of birth: '.(string) ($profile['date_of_birth'] ?? ''),
            'Mobile: '.(string) ($profile['mobile_number'] ?? ''),
            $address !== '' ? 'Address: '.$address : null,
        ]));

        return trim($details."\n\n".$contact);
    }
}

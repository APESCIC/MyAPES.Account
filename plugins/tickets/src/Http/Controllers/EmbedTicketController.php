<?php

namespace Plugins\Tickets\Http\Controllers;

use App\Core\Accounts\AccountClassifier;
use App\Core\BotProtection\BotProtection;
use App\Core\Embed\EmbedPreviewToken;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmissionGuard;
use App\Core\Embed\EmbedSubmitToken;
use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Embed\OriginNormaliser;
use App\Core\Embed\Support\EmbedParentOrigin;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Http\Controllers\Controller;
use App\Rules\NotStaffEmail;
use App\Services\AuditLogger;
use App\Support\ClientIdentityRules;
use App\Support\PersonName;
use App\Support\PrivacyNotice;
use App\Support\Theme\EmbedTheme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Plugins\Tickets\Embed\GuestTicketCreator;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\TicketCategoryResolver;
use Plugins\Tickets\TicketServiceConfiguration;
use Throwable;

/**
 * Guest embed form, token mint, submit and email verify (#682–#692, #1004).
 */
class EmbedTicketController extends Controller
{
    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly TicketCategoryResolver $categories,
        private readonly AccountClassifier $accounts,
    ) {}

    public function loader(Request $request): Response
    {
        $path = $request->routeIs('embed.forms.loader')
            ? public_path('vendor/embed/embed-loader.js')
            : public_path('vendor/tickets/embed-loader.js');
        abort_unless(is_file($path), 404);

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function show(Request $request, string $publicKey): View|Response
    {
        $form = $this->resolveForm($publicKey);
        $theme = $this->themeChoice($request, $form);
        if (! $form->acceptsSubmissions()) {
            return response()->view('tickets::embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $this->rejectStaffUsingEmbedAsSelf($request);

        $origin = EmbedParentOrigin::fromRequest($request);
        $token = $request->query('token');
        $tokenOk = EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin);

        if (! $tokenOk) {
            return response()->view('tickets::embed.denied', [
                'form' => $form,
                'reason' => 'token',
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $showRoute = $request->routeIs('embed.forms.show') ? 'embed.forms.show' : 'tickets.embed.show';

        return response()->view('tickets::embed.form', $this->formViewData(
            $request,
            $form,
            is_string($token) ? $token : '',
            preview: false,
            storeUrl: route(
                $showRoute === 'embed.forms.show' ? 'embed.forms.store' : 'tickets.embed.store',
                $form->public_key,
            ),
            origin: $origin ?? '',
        ));
    }

    public function preview(Request $request, string $publicKey): View
    {
        $form = $this->resolveForm($publicKey);
        $this->lockPreviewFraming($request);
        $token = $request->query('preview_token');
        abort_unless(EmbedPreviewToken::matches($form->getPublicKey(), is_string($token) ? $token : null), 403);

        return view('tickets::embed.form', $this->formViewData(
            $request,
            $form,
            is_string($token) ? $token : '',
            preview: true,
            storeUrl: route('embed.forms.preview.store', $form->public_key),
            origin: '',
        ));
    }

    public function previewStore(Request $request, string $publicKey): View
    {
        $form = $this->resolveForm($publicKey);
        $this->lockPreviewFraming($request);
        $token = $request->input('preview_token', $request->query('preview_token'));
        abort_unless(EmbedPreviewToken::matches($form->getPublicKey(), is_string($token) ? $token : null), 403);

        $theme = $this->themeChoice($request, $form);

        return view('tickets::embed.preview-received', [
            'form' => $form,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'confirmationText' => $this->previewText($request, 'confirmation_text', $form->confirmation_text, 2000),
        ]);
    }

    public function mintToken(Request $request, string $publicKey): JsonResponse
    {
        $form = $this->resolveForm($publicKey);
        abort_unless($form->acceptsSubmissions(), 403);

        $origin = EmbedParentOrigin::fromRequest($request);
        abort_unless($form->allowsOrigin($origin), 403);

        $this->rejectStaffUsingEmbedAsSelf($request);

        $showRoute = $request->routeIs('embed.forms.token') ? 'embed.forms.show' : 'tickets.embed.show';

        return response()->json([
            'token' => EmbedSessionToken::mint($form, (string) $origin),
            'form_url' => route($showRoute, ['publicKey' => $form->public_key]),
            'expires_in' => EmbedSessionToken::TTL_SECONDS,
        ]);
    }

    public function store(
        Request $request,
        string $publicKey,
        BotProtection $botProtection,
        GuestTicketCreator $creator,
        AuditLogger $auditLogger,
        EmbedSubmissionGuard $guard,
    ): RedirectResponse|Response {
        $form = $this->resolveForm($publicKey);
        if (! $form->acceptsSubmissions()) {
            $theme = $this->themeChoice($request, $form);

            return response()->view('tickets::embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $this->rejectStaffUsingEmbedAsSelf($request);

        $origin = EmbedParentOrigin::fromRequest($request) ?? '';
        $adminUrl = route('admin.forms.show', [
            'form' => 'tickets.embed.'.$form->id,
            'tab' => 'embedding',
        ]);

        try {
            $token = $request->input('embed_token');
            if (! EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin)) {
                throw ValidationException::withMessages([
                    'embed_token' => __('tickets::embed.validation.token'),
                ]);
            }

            $submitToken = $request->input(EmbedSubmitToken::FIELD);
            if (! EmbedSubmitToken::consume($form, is_string($submitToken) ? $submitToken : null, $origin)) {
                throw ValidationException::withMessages([
                    EmbedSubmitToken::FIELD => __('tickets::embed.validation.submit_token'),
                ]);
            }

            $guard->consumeAttempt($request, $form, $adminUrl);

            $services = $this->enabledServicesFor($form);
            $serviceKeys = array_column($services, 'key');

            $validated = $request->validate(array_merge(
                ClientIdentityRules::nameAndDobRules(),
                ClientIdentityRules::addressAndMobileRules(),
                [
                    'email' => ['required', 'string', 'email', 'max:255', new NotStaffEmail],
                    'service' => ['required', 'string', Rule::in($serviceKeys)],
                    'service_area' => ['required', 'string', 'max:64'],
                    'subject' => ['required', 'string', 'max:255'],
                    'priority' => ['required', 'string', Rule::in(TicketController::PUBLIC_CREATE_PRIORITIES)],
                    'description' => ['required', 'string', 'max:10000'],
                    'sub_category' => ['nullable', 'string', 'max:64'],
                    'affected_website_key' => ['nullable', 'string', 'max:64'],
                    'registration_consent' => ['accepted'],
                    'embed_token' => ['required', 'string'],
                    EmbedSubmitToken::FIELD => ['required', 'string'],
                ],
            ), array_merge(ClientIdentityRules::messages(), [
                'registration_consent.accepted' => __('tickets::embed.validation.consent'),
            ]));

            $service = $validated['service'];
            $definition = $this->ticketServices->for($service);
            if (! in_array($validated['service_area'], $definition->serviceAreas, true)) {
                throw ValidationException::withMessages([
                    'service_area' => __('tickets::embed.validation.service_area'),
                ]);
            }

            if ($form->spam_score_threshold !== null) {
                $request->attributes->set('bot_protection.threshold_override', (float) $form->spam_score_threshold);
            }
            if ($form->honeypot_enabled === false) {
                $request->attributes->set('bot_protection.skip_honeypot', true);
            }
            if ($form->min_fill_enabled === false) {
                $request->attributes->set('bot_protection.skip_min_fill', true);
            }

            $botProtection->check($request, BotProtection::TICKET_EMBED);
        } catch (ValidationException $exception) {
            if (array_key_exists(BotProtection::ERROR_KEY, $exception->errors())) {
                $guard->noteRefusal($form, 'bot', $adminUrl);
            }

            return $this->invalidSubmission($request, $form, $origin, $exception);
        }

        $ticket = $creator->createUnverified($form, [
            'name' => PersonName::display($validated['first_name'], $validated['last_name']),
            'email' => $validated['email'],
            'service' => $service,
            'service_area' => $validated['service_area'],
            'subject' => $validated['subject'],
            'details' => $this->descriptionWithContact($validated),
            'priority' => $validated['priority'],
            'sub_category' => $validated['sub_category'] ?? null,
            'affected_website_key' => $validated['affected_website_key'] ?? null,
            'source_origin' => $origin,
            'source_website' => OriginNormaliser::websiteLabel($origin),
        ], $auditLogger);

        return response()
            ->view('tickets::embed.success', [
                'form' => $form,
                'ticket' => $ticket,
                'parentOrigin' => $origin,
            ]);
    }

    public function verify(string $token, AuditLogger $auditLogger): View
    {
        $ticket = app(GuestTicketCreator::class)->verifyEmail($token, $auditLogger);

        return view('tickets::embed.verified', [
            'ticket' => $ticket,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formViewData(
        Request $request,
        TicketEmbedForm $form,
        string $token,
        bool $preview,
        string $storeUrl,
        string $origin,
    ): array {
        $theme = $this->themeChoice($request, $form);
        $services = $this->enabledServicesFor($form);

        return [
            'form' => $form,
            'services' => $services,
            'token' => $token,
            'parentOrigin' => $origin,
            'storeUrl' => $storeUrl,
            'preview' => $preview,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'confirmationText' => $preview
                ? $this->previewText($request, 'confirmation_text', $form->confirmation_text, 2000)
                : null,
            'consentText' => $preview
                ? $this->previewText($request, 'consent_text', $form->consent_text, 5000)
                : $form->consent_text,
            'priorities' => TicketController::PUBLIC_CREATE_PRIORITIES,
            'cicGroups' => $form->allowsService('apes-cic')
                ? $this->categories->serviceAreas('apes-cic')
                : [],
            'cicWebsites' => $form->allowsService('apes-cic')
                ? $this->categories->websites('apes-cic')
                : [],
            'privacyNoticeUrl' => PrivacyNotice::url(),
            'privacyOpensExternally' => true,
            'submitToken' => $preview || $origin === ''
                ? ''
                : EmbedSubmitToken::mint($form, $origin),
        ];
    }

    private function invalidSubmission(
        Request $request,
        TicketEmbedForm $form,
        string $origin,
        ValidationException $exception,
    ): Response {
        $request->session()->put('_old_input', $request->except([
            '_token',
            'embed_token',
            EmbedSubmitToken::FIELD,
            'preview_token',
            BotProtection::TOKEN_FIELD,
            BotProtection::HONEYPOT_FIELD,
        ]));

        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag($exception->errors()));
        view()->share('errors', $errors);

        $storeRoute = $request->routeIs('embed.forms.store') ? 'embed.forms.store' : 'tickets.embed.store';

        return response()->view('tickets::embed.form', $this->formViewData(
            $request,
            $form,
            (string) $request->input('embed_token', ''),
            preview: false,
            storeUrl: route($storeRoute, $form->public_key),
            origin: $origin,
        ), 422);
    }

    /**
     * @return array{skin: string, mode: string}
     */
    private function themeChoice(Request $request, TicketEmbedForm $form): array
    {
        $skin = $form->embedSkin();
        $mode = $form->embedMode();

        $requestedSkin = $request->query('theme_skin', $request->input('theme_skin'));
        if (is_string($requestedSkin) && EmbedTheme::hasSkin($requestedSkin)) {
            $skin = $requestedSkin;
        }

        $requestedMode = $request->query('theme', $request->query('theme_mode', $request->input('theme_mode')));
        if (is_string($requestedMode) && EmbedTheme::hasMode($requestedMode)) {
            $mode = $requestedMode;
        }

        return ['skin' => $skin, 'mode' => $mode];
    }

    private function previewText(Request $request, string $key, ?string $saved, int $max): ?string
    {
        $value = $request->query($key, $request->input($key));
        if (! is_string($value) || trim($value) === '') {
            return $saved;
        }

        return mb_substr(trim($value), 0, $max);
    }

    private function lockPreviewFraming(Request $request): void
    {
        $request->attributes->set(ApplyEmbedFrameAncestors::REQUEST_KEY, ["'self'"]);
    }

    private function resolveForm(string $publicKey): TicketEmbedForm
    {
        // Form-set Extensions (#1100): host plugin disabled everywhere → 404 (pause stays per-form status).
        abort_unless(
            ModuleInstallation::query()
                ->where('module_key', 'tickets')
                ->where('enabled', true)
                ->exists(),
            404,
        );

        return TicketEmbedForm::query()->where('public_key', $publicKey)->firstOrFail();
    }

    private function rejectStaffUsingEmbedAsSelf(Request $request): void
    {
        $user = $request->user();
        if ($user !== null && $this->accounts->isStaffSide($user)) {
            abort(403, __('tickets::embed.staff_blocked'));
        }
    }

    /**
     * Keep the guest identity on the ticket. Embed tickets have no profile columns,
     * so the contact lines travel with the description.
     *
     * @param  array<string, mixed>  $validated
     */
    private function descriptionWithContact(array $validated): string
    {
        $address = implode(', ', array_values(array_filter([
            $validated['address_line_1'] ?? null,
            $validated['address_line_2'] ?? null,
            $validated['town_city'] ?? null,
            $validated['county'] ?? null,
            $validated['postcode'] ?? null,
        ], static fn (mixed $part): bool => is_string($part) && trim($part) !== '')));

        $contact = implode("\n", array_filter([
            'Date of birth: '.(string) ($validated['date_of_birth'] ?? ''),
            'Mobile: '.(string) ($validated['mobile_number'] ?? ''),
            $address !== '' ? 'Address: '.$address : null,
        ]));

        return trim((string) $validated['description']."\n\n".$contact);
    }

    /**
     * @return list<array{key: string, label: string, areas: list<array{key: string, label: string}>}>
     */
    private function enabledServicesFor(TicketEmbedForm $form): array
    {
        $out = [];
        foreach ($form->enabled_services ?? [] as $key) {
            if (! is_string($key) || ! $form->allowsService($key)) {
                continue;
            }
            try {
                $definition = $this->ticketServices->for($key);
            } catch (Throwable) {
                continue;
            }
            $out[] = [
                'key' => $key,
                'label' => $definition->serviceName,
                'areas' => array_map(
                    fn (string $area): array => [
                        'key' => $area,
                        'label' => $this->categories->labelForArea($key, $area),
                    ],
                    $definition->serviceAreas,
                ),
            ];
        }

        return $out;
    }
}

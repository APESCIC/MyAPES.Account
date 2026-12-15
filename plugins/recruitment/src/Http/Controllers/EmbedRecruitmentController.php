<?php

namespace Plugins\Recruitment\Http\Controllers;

use App\Core\Accounts\AccountClassifier;
use App\Core\BotProtection\BotProtection;
use App\Core\Embed\EmbedPreviewToken;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmissionGuard;
use App\Core\Embed\EmbedSubmitToken;
use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Embed\Support\EmbedParentOrigin;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\ModuleSettingsService;
use App\Support\Theme\EmbedTheme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Plugins\Recruitment\Forms\RecruitmentApplicationRules;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Notifications\RecruitmentApplicationReceivedNotification;
use Plugins\Recruitment\RecruitmentAudience;

/**
 * Public embed for a live volunteer form (#1102). Signed-in public accounts submit.
 */
class EmbedRecruitmentController extends Controller
{
    public function __construct(
        private readonly AccountClassifier $accounts,
        private readonly RecruitmentApplicationRules $rules,
        private readonly ModuleSettingsService $moduleSettings,
    ) {}

    public function show(Request $request, string $publicKey): View|Response
    {
        $form = $this->resolveForm($publicKey);
        $theme = $this->themeChoice($request, $form);
        if (! $form->acceptsSubmissions()) {
            return response()->view('recruitment::embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $origin = EmbedParentOrigin::fromRequest($request);
        $token = $request->query('token');
        $tokenOk = EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin);
        if (! $tokenOk) {
            return response()->view('recruitment::embed.denied', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        return response()->view('recruitment::embed.form', $this->formViewData(
            $request,
            $form,
            is_string($token) ? $token : '',
            preview: false,
            storeUrl: route('embed.forms.store', $form->public_key),
            origin: $origin ?? '',
        ));
    }

    public function preview(Request $request, string $publicKey): View
    {
        $form = $this->resolveForm($publicKey);
        $this->lockPreviewFraming($request);
        $token = $request->query('preview_token');
        abort_unless(EmbedPreviewToken::matches($form->getPublicKey(), is_string($token) ? $token : null), 403);

        return view('recruitment::embed.form', $this->formViewData(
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

        return view('recruitment::embed.preview-received', [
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

        return response()->json([
            'token' => EmbedSessionToken::mint($form, (string) $origin),
            'form_url' => route('embed.forms.show', ['publicKey' => $form->public_key]),
            'expires_in' => EmbedSessionToken::TTL_SECONDS,
        ]);
    }

    public function store(
        Request $request,
        string $publicKey,
        BotProtection $botProtection,
        AuditLogger $auditLogger,
        EmbedSubmissionGuard $guard,
    ): View|Response {
        $form = $this->resolveForm($publicKey);
        $theme = $this->themeChoice($request, $form);
        if (! $form->acceptsSubmissions()) {
            return response()->view('recruitment::embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $origin = EmbedParentOrigin::fromRequest($request) ?? '';
        $adminUrl = route('admin.forms.show', [
            'form' => $form->registryKey(),
            'tab' => 'embedding',
        ]);

        try {
            $token = $request->input('embed_token');
            if (! EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin)) {
                throw ValidationException::withMessages([
                    'embed_token' => __('recruitment::embed.validation.token'),
                ]);
            }

            $submitToken = $request->input(EmbedSubmitToken::FIELD);
            if (! EmbedSubmitToken::consume($form, is_string($submitToken) ? $submitToken : null, $origin)) {
                throw ValidationException::withMessages([
                    EmbedSubmitToken::FIELD => __('recruitment::embed.validation.submit_token'),
                ]);
            }

            $guard->consumeAttempt($request, $form, $adminUrl);

            $user = $request->user();
            if ($user === null) {
                throw ValidationException::withMessages([
                    'statement' => __('recruitment::embed.sign_in_to_send'),
                ]);
            }

            if ($this->accounts->isStaffSide($user) || app(RecruitmentAudience::class)->denies($user)) {
                throw ValidationException::withMessages([
                    'statement' => __('recruitment::embed.staff_blocked'),
                ]);
            }

            $role = $form->recruitmentRole;
            if ($role === null || ! $role->isOpen()) {
                throw ValidationException::withMessages([
                    'statement' => __('recruitment::embed.validation.role_closed'),
                ]);
            }

            Gate::authorize('create', [RecruitmentApplication::class, $role]);

            $existing = RecruitmentApplication::query()
                ->where('recruitment_role_id', $role->id)
                ->where('user_id', $user->id)
                ->first();
            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'statement' => __('recruitment::public.validation.you_have_already_applied_for_this_role_each_person_may_'),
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

            $validated = $this->rules->validate($request, $role, requireConsent: true);
            $botProtection->check($request, BotProtection::RECRUITMENT);
        } catch (ValidationException $exception) {
            if (array_key_exists(BotProtection::ERROR_KEY, $exception->errors())) {
                $guard->noteRefusal($form, 'bot', $adminUrl);
            }

            return $this->invalidSubmission($request, $form, $origin, $exception);
        }

        $application = RecruitmentApplication::submitAgainstOpenRole($role, $user, [
            'statement' => $validated['statement'],
            'answers' => $this->rules->answers($role, $validated),
        ]);
        $application->forceFill(['recruitment_form_id' => $form->id])->save();

        $auditLogger->record(
            'apes-cic.recruitment_application.submitted',
            $user,
            $application,
        );
        $auditLogger->record(
            'recruitment.application.consent_recorded',
            $user,
            $application,
            [
                'form_key' => $form->registryKey(),
                'policy_version' => $form->policyVersion(),
                'recruitment_role_id' => $role->id,
            ],
        );

        $user->notify(new RecruitmentApplicationReceivedNotification($application));

        return view('recruitment::embed.success', [
            'form' => $form,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'confirmationText' => $form->confirmation_text,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formViewData(
        Request $request,
        RecruitmentForm $form,
        string $token,
        bool $preview,
        string $storeUrl,
        string $origin,
    ): array {
        $theme = $this->themeChoice($request, $form);
        $role = $form->recruitmentRole?->loadMissing('questions');
        $user = $request->user();
        $blocked = $user !== null && (
            $this->accounts->isStaffSide($user) || app(RecruitmentAudience::class)->denies($user)
        );

        return [
            'form' => $form,
            'role' => $role,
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
                ? ($this->previewText($request, 'consent_text', $form->consent_text, 5000) ?: $form->consentWording())
                : $form->consentWording(),
            'privacyNoticeUrl' => $form->privacyNoticeUrl(),
            'signedIn' => $user !== null,
            'blocked' => $blocked,
            'showRecaptchaNote' => app(BotProtection::class)->enabled(),
            'submitToken' => $preview || $origin === ''
                ? ''
                : EmbedSubmitToken::mint($form, $origin),
        ];
    }

    private function invalidSubmission(
        Request $request,
        RecruitmentForm $form,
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

        return response()->view('recruitment::embed.form', $this->formViewData(
            $request,
            $form,
            (string) $request->input('embed_token', ''),
            preview: false,
            storeUrl: route('embed.forms.store', $form->public_key),
            origin: $origin,
        ), 422);
    }

    /**
     * @return array{skin: string, mode: string}
     */
    private function themeChoice(Request $request, RecruitmentForm $form): array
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

    private function resolveForm(string $publicKey): RecruitmentForm
    {
        abort_unless(
            ModuleInstallation::query()
                ->where('module_key', 'recruitment')
                ->where('enabled', true)
                ->exists(),
            404,
        );
        abort_unless($this->moduleSettings->recruitmentPublicApplyEnabled(), 404);

        return RecruitmentForm::query()->where('public_key', $publicKey)->firstOrFail();
    }
}

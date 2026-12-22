<?php

namespace App\Http\Controllers\Embed;

use App\Core\BotProtection\BotProtection;
use App\Core\Embed\EmbedPreviewToken;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmitToken;
use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Embed\Support\EmbedParentOrigin;
use App\Core\Forms\CustomForm;
use App\Core\Forms\CustomFormField;
use App\Core\Forms\CustomFormSubmission;
use App\Core\Forms\FormHubSettings;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubSettingsService;
use App\Support\Theme\EmbedTheme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Embedded custom forms (#1154).
 */
class EmbedCustomFormController extends Controller
{
    public function show(Request $request, string $publicKey): View|Response
    {
        $form = $this->resolveForm($publicKey);
        $theme = $this->themeChoice($request, $form);
        if (! $form->acceptsSubmissions()) {
            return response()->view('forms.embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $origin = EmbedParentOrigin::fromRequest($request);
        $token = $request->query('token');
        if (! EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin)) {
            return response()->view('forms.embed.denied', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        return response()->view('forms.embed.form', $this->formViewData(
            $request,
            $form,
            is_string($token) ? $token : '',
            preview: false,
            origin: $origin ?? '',
        ));
    }

    public function preview(Request $request, string $publicKey): View
    {
        $form = $this->resolveForm($publicKey);
        $this->lockPreviewFraming($request);
        $token = $request->query('preview_token');
        abort_unless(EmbedPreviewToken::matches($form->getPublicKey(), is_string($token) ? $token : null), 403);

        return view('forms.embed.form', $this->formViewData(
            $request,
            $form,
            is_string($token) ? $token : '',
            preview: true,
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

        return view('forms.embed.received', [
            'form' => $form,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'confirmationText' => $this->previewText($request, 'confirmation_text', $form->confirmation_text, 2000),
            'preview' => true,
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

    public function store(Request $request, string $publicKey, BotProtection $botProtection): View|Response
    {
        $form = $this->resolveForm($publicKey);
        $theme = $this->themeChoice($request, $form);
        if (! $form->acceptsSubmissions()) {
            return response()->view('forms.embed.inactive', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $origin = EmbedParentOrigin::fromRequest($request) ?? '';
        $token = $request->input('embed_token');
        $submitToken = $request->input(EmbedSubmitToken::FIELD);
        if (! EmbedSessionToken::validFor($form, is_string($token) ? $token : null, $origin)
            || ! EmbedSubmitToken::consume($form, is_string($submitToken) ? $submitToken : null, $origin)) {
            return response()->view('forms.embed.denied', [
                'form' => $form,
                'themeSkin' => $theme['skin'],
                'themeMode' => $theme['mode'],
            ], 403);
        }

        $this->applySpamFlags($request, $form);
        $botProtection->check($request, BotProtection::CUSTOM);

        $validator = Validator::make($request->all(), $this->rules($form));
        if ($validator->fails()) {
            return response()->view('forms.embed.form', $this->formViewData(
                $request,
                $form,
                is_string($token) ? $token : '',
                preview: false,
                origin: $origin,
            ) + ['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $answers = [];
        $email = null;
        foreach ($form->fields as $field) {
            $value = $validated[$field->name] ?? ($field->type === CustomFormField::TYPE_CHECKBOX ? false : null);
            if ($field->type === CustomFormField::TYPE_CHECKBOX) {
                $value = $request->boolean($field->name) ? __('forms.custom.yes') : __('forms.custom.no');
            }
            $answers[$field->name] = $value;
            if ($email === null && $field->type === CustomFormField::TYPE_EMAIL && is_string($value) && $value !== '') {
                $email = $value;
            }
        }

        CustomFormSubmission::query()->create([
            'custom_form_id' => $form->id,
            'answers' => $answers,
            'submitter_email' => $email,
            'submitted_at' => now(),
        ]);

        return view('forms.embed.received', [
            'form' => $form,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'confirmationText' => $form->confirmation_text ?: __('forms.custom.thanks'),
            'preview' => false,
            'parentOrigin' => $origin,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formViewData(Request $request, CustomForm $form, string $token, bool $preview, string $origin): array
    {
        $theme = $this->themeChoice($request, $form);

        return [
            'form' => $form,
            'fields' => $form->fields,
            'consent' => $this->consent($form, $request, $preview),
            'token' => $token,
            'submitToken' => $preview || $origin === '' ? '' : EmbedSubmitToken::mint($form, $origin),
            'parentOrigin' => $origin,
            'preview' => $preview,
            'themeSkin' => $theme['skin'],
            'themeMode' => $theme['mode'],
            'storeUrl' => $preview
                ? route('embed.forms.preview.store', $form->public_key)
                : route('embed.forms.store', $form->public_key),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(CustomForm $form): array
    {
        $rules = [];
        foreach ($form->fields as $field) {
            $rules[$field->name] = $this->rulesFor($field);
            if ($field->type === CustomFormField::TYPE_MULTIPLE_CHOICE) {
                $rules[$field->name.'.*'] = ['string', 'max:160'];
            }
        }
        if ($this->consent($form, request(), false) !== '') {
            $rules['consent'] = ['accepted'];
        }

        return $rules;
    }

    /**
     * @return list<mixed>
     */
    private function rulesFor(CustomFormField $field): array
    {
        $rules = [$field->required ? 'required' : 'nullable'];

        return match ($field->type) {
            CustomFormField::TYPE_EMAIL => [...$rules, 'email', 'max:255'],
            CustomFormField::TYPE_PHONE => [...$rules, 'string', 'max:40'],
            CustomFormField::TYPE_LONG_MESSAGE => [...$rules, 'string', 'max:5000'],
            CustomFormField::TYPE_DATE => [...$rules, 'date'],
            CustomFormField::TYPE_CHECKBOX => $field->required ? ['accepted'] : ['sometimes', 'boolean'],
            CustomFormField::TYPE_SINGLE_CHOICE => [...$rules, 'string', Rule::in($field->options ?? [])],
            CustomFormField::TYPE_MULTIPLE_CHOICE => $field->required ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            default => [...$rules, 'string', 'max:255'],
        };
    }

    private function consent(CustomForm $form, Request $request, bool $preview): string
    {
        if ($preview) {
            $override = $request->query('consent_text', $request->input('consent_text'));
            if (is_string($override) && trim($override) !== '') {
                return mb_substr(trim($override), 0, 5000);
            }
        }

        $hub = app(FormHubSettingsService::class)->row($form->registryKey());
        $text = trim((string) ($form->consent_text ?: $hub?->consent_text));

        return $text;
    }

    private function applySpamFlags(Request $request, CustomForm $form): void
    {
        $settings = FormHubSettings::query()->find($form->registryKey());
        $honeypot = $form->honeypot_enabled ?? $settings?->honeypot_enabled;
        $minFill = $form->min_fill_enabled ?? $settings?->min_fill_enabled;
        if ($honeypot === false) {
            $request->attributes->set('bot_protection.skip_honeypot', true);
        }
        if ($minFill === false) {
            $request->attributes->set('bot_protection.skip_min_fill', true);
        }
    }

    /**
     * @return array{skin: string, mode: string}
     */
    private function themeChoice(Request $request, CustomForm $form): array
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

    private function resolveForm(string $publicKey): CustomForm
    {
        $form = CustomForm::query()->where('public_key', $publicKey)->with('fields')->first();
        abort_if($form === null || ! $form->isEmbeddable(), 404);

        return $form;
    }
}

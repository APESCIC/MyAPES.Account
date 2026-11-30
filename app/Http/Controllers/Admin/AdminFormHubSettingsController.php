<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Per-form spam protection and privacy settings (#995).
 */
class AdminFormHubSettingsController extends Controller
{
    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubAudit $formAudit,
    ) {}

    public function updateSpam(
        Request $request,
        FormRegistry $registry,
        FormHubSettingsService $settings,
        string $form,
    ): RedirectResponse {
        $definition = $registry->find($form);
        abort_if($definition === null || $definition->external, 404);

        $canThreshold = $this->formsAccess->canUseFullFormsAdmin($request->user());
        $rules = [
            'honeypot_enabled' => ['sometimes', 'boolean'],
            'min_fill_enabled' => ['sometimes', 'boolean'],
        ];
        if ($canThreshold) {
            $rules['spam_score_threshold'] = ['nullable', 'numeric', 'min:0', 'max:1'];
        }

        $validated = $request->validate($rules);

        $payload = [
            'honeypot_enabled' => $request->boolean('honeypot_enabled'),
            'min_fill_enabled' => $request->boolean('min_fill_enabled'),
        ];

        if ($canThreshold) {
            $payload['spam_score_threshold'] = isset($validated['spam_score_threshold'])
                ? (float) $validated['spam_score_threshold']
                : null;
        }

        $before = [];
        if ($embed = $settings->embedForm($form)) {
            $before = $embed->only(['spam_score_threshold', 'honeypot_enabled', 'min_fill_enabled']);
            $embed->fill($payload)->save();
        } else {
            $before = $settings->row($form)?->only(['spam_score_threshold', 'honeypot_enabled', 'min_fill_enabled']) ?? [];
            $settings->upsert($form, $payload);
        }

        $this->formAudit->record('admin.forms.spam_updated', $request->user(), [
            'form_key' => $form,
            'before' => $before,
            'after' => $payload,
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'spam'])
            ->with('status', __('admin.forms.spam.saved'));
    }

    public function updatePrivacy(
        Request $request,
        FormRegistry $registry,
        FormHubSettingsService $settings,
        string $form,
    ): RedirectResponse {
        $definition = $registry->find($form);
        abort_if($definition === null || $definition->external, 404);

        $validated = $request->validate([
            'consent_text' => ['nullable', 'string', 'max:5000'],
            'privacy_notice_url' => ['nullable', 'string', 'max:500'],
            'policy_version' => ['nullable', 'string', 'max:32'],
        ]);

        $payload = [
            'consent_text' => $validated['consent_text'] ?? null,
            'privacy_notice_url' => $validated['privacy_notice_url'] ?? null,
            'policy_version' => $validated['policy_version'] ?? null,
        ];

        if ($embed = $settings->embedForm($form)) {
            $before = $embed->only(array_keys($payload));
            $embed->fill($payload)->save();
        } else {
            $before = $settings->row($form)?->only(array_keys($payload));
            $settings->upsert($form, $payload);
        }

        $this->formAudit->record('admin.forms.privacy_updated', $request->user(), [
            'form_key' => $form,
            'before' => $before ?? [],
            'after' => $payload,
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'privacy'])
            ->with('status', __('admin.forms.privacy.saved'));
    }
}
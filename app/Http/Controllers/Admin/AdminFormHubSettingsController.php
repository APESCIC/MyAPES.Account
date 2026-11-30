<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubSettingsService;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Per-form spam protection and privacy settings (#995).
 */
class AdminFormHubSettingsController extends Controller
{
    public function updateSpam(Request $request, FormRegistry $registry, FormHubSettingsService $settings, string $form, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeManage($request);
        $definition = $registry->find($form);
        abort_if($definition === null || $definition->external, 404);

        $validated = $request->validate([
            'spam_score_threshold' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'honeypot_enabled' => ['sometimes', 'boolean'],
            'min_fill_enabled' => ['sometimes', 'boolean'],
        ]);

        $payload = [
            'spam_score_threshold' => isset($validated['spam_score_threshold'])
                ? (float) $validated['spam_score_threshold']
                : null,
            'honeypot_enabled' => $request->boolean('honeypot_enabled'),
            'min_fill_enabled' => $request->boolean('min_fill_enabled'),
        ];

        if ($embed = $settings->embedForm($form)) {
            $embed->fill($payload)->save();
        } else {
            $settings->upsert($form, $payload);
        }

        $audit->record('admin.forms.spam_updated', $request->user(), context: [
            'form_key' => $form,
            'spam_score_threshold' => $payload['spam_score_threshold'],
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'spam'])
            ->with('status', __('admin.forms.spam.saved'));
    }

    public function updatePrivacy(Request $request, FormRegistry $registry, FormHubSettingsService $settings, string $form, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeManage($request);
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
            $embed->fill($payload)->save();
        } else {
            $settings->upsert($form, $payload);
        }

        $audit->record('admin.forms.privacy_updated', $request->user(), context: [
            'form_key' => $form,
            'policy_version' => $payload['policy_version'],
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'privacy'])
            ->with('status', __('admin.forms.privacy.saved'));
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()?->can('admin.settings.manage') || $request->user()?->can('forms.manage'),
            403,
        );
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormHubTab;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Rotate an embed public key (#1006). Administrators only.
 */
class AdminFormEmbedKeyController extends Controller
{
    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubSettingsService $settings,
        private readonly FormHubAudit $formAudit,
    ) {}

    public function rotate(Request $request, FormRegistry $registry, string $form): RedirectResponse
    {
        abort_unless($this->formsAccess->canUseFullFormsAdmin($request->user()), 403);

        $definition = $registry->find($form);
        abort_if($definition === null || ! $definition->embeddable, 404);

        $embed = $this->settings->embedForm($form);
        abort_unless($embed instanceof Model && method_exists($embed, 'rotateCredentials'), 404);

        $embed->rotateCredentials();

        $context = ['form_key' => $form];
        if (str_starts_with($form, 'tickets.embed.')) {
            $context['ticket_embed_form_id'] = $embed->getKey();
        }
        if (str_starts_with($form, 'recruitment.form.')) {
            $context['recruitment_form_id'] = $embed->getKey();
        }

        $this->formAudit->recordChange('admin.forms.embed_key_rotated', $request->user(), [
            'key_rotated' => false,
        ], [
            'key_rotated' => true,
        ], $context);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __('admin.forms.embedding.rotated', ['name' => $embed->name]));
    }
}

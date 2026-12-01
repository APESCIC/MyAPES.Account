<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormHubTab;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\Tickets\Models\TicketEmbedForm;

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
        abort_if($embed === null, 404);

        $previousKey = $embed->public_key;
        $embed->forceFill([
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
        ])->save();

        $this->formAudit->record('admin.forms.embed_key_rotated', $request->user(), [
            'form_key' => $form,
            'ticket_embed_form_id' => $embed->id,
            'previous_public_key' => $previousKey,
            'public_key' => $embed->public_key,
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __('admin.forms.embedding.rotated', ['name' => $embed->name]));
    }
}

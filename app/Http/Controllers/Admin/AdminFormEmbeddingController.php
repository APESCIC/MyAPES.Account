<?php

namespace App\Http\Controllers\Admin;

use App\Core\Embed\AllowedOriginValidator;
use App\Core\Forms\FormHubTab;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Make embeddable, allowed websites and pause (#1005).
 */
class AdminFormEmbeddingController extends Controller
{
    public function __construct(
        private readonly FormHubSettingsService $settings,
        private readonly FormHubAudit $formAudit,
        private readonly AllowedOriginValidator $origins,
    ) {}

    public function update(Request $request, FormRegistry $registry, string $form): RedirectResponse
    {
        $embed = $this->embedForm($registry, $form);

        $validated = $request->validate([
            'allowed_origins' => ['nullable', 'string', 'max:4000'],
        ]);

        $origins = $this->origins->parse((string) ($validated['allowed_origins'] ?? ''));
        $enabled = $request->boolean('embedding_enabled');
        $before = [
            'embedding_enabled' => $embed->embeddingIsEnabled(),
            'allowed_origins' => $embed->allowed_origins,
        ];

        $embed->fill([
            'embedding_enabled' => $enabled,
            'allowed_origins' => $origins,
        ])->save();

        $this->formAudit->record('admin.forms.embedding_updated', $request->user(), [
            'form_key' => $form,
            'ticket_embed_form_id' => $embed->id,
            'before' => $before,
            'after' => [
                'embedding_enabled' => $embed->embeddingIsEnabled(),
                'allowed_origins' => $embed->allowed_origins,
            ],
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __('admin.forms.embedding.saved'));
    }

    public function pause(Request $request, FormRegistry $registry, string $form): RedirectResponse
    {
        $embed = $this->embedForm($registry, $form);
        $beforeStatus = $embed->status;
        $origins = $embed->allowed_origins;

        $embed->status = $embed->status === TicketEmbedForm::STATUS_LIVE
            ? TicketEmbedForm::STATUS_PAUSED
            : TicketEmbedForm::STATUS_LIVE;
        $embed->syncLegacyActive();
        $embed->save();

        $live = $embed->status === TicketEmbedForm::STATUS_LIVE;
        $this->formAudit->record(
            $live ? 'admin.forms.embedding_resumed' : 'admin.forms.embedding_paused',
            $request->user(),
            [
                'form_key' => $form,
                'ticket_embed_form_id' => $embed->id,
                'status' => $embed->status,
                'before_status' => $beforeStatus,
                'allowed_origins' => $origins,
            ],
        );

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __($live
                ? 'admin.forms.embedding.resumed'
                : 'admin.forms.embedding.paused', ['name' => $embed->name]));
    }

    private function embedForm(FormRegistry $registry, string $form): TicketEmbedForm
    {
        $definition = $registry->find($form);
        abort_if($definition === null || ! $definition->embeddable, 404);

        $embed = $this->settings->embedForm($form);
        abort_if($embed === null, 404);

        return $embed;
    }
}

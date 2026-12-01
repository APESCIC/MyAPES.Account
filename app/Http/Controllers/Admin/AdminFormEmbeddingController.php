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
        $beforeEnabled = $embed->embeddingIsEnabled();
        $beforeOrigins = $embed->normalisedOrigins();

        $embed->fill([
            'embedding_enabled' => $enabled,
            'allowed_origins' => $origins,
        ])->save();

        $context = [
            'form_key' => $form,
            'ticket_embed_form_id' => $embed->id,
        ];

        if ($beforeEnabled !== $embed->embeddingIsEnabled()) {
            $this->formAudit->recordChange(
                'admin.forms.embedding_switched',
                $request->user(),
                ['embedding_enabled' => $beforeEnabled],
                ['embedding_enabled' => $embed->embeddingIsEnabled()],
                $context,
            );
        }

        if ($beforeOrigins !== $embed->normalisedOrigins()) {
            $this->formAudit->recordChange(
                'admin.forms.embedding_allowlist_updated',
                $request->user(),
                ['allowed_origins' => $beforeOrigins],
                ['allowed_origins' => $embed->normalisedOrigins()],
                $context,
            );
        }

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __('admin.forms.embedding.saved'));
    }

    public function pause(Request $request, FormRegistry $registry, string $form): RedirectResponse
    {
        $embed = $this->embedForm($registry, $form);
        $beforeStatus = $embed->status;

        $embed->status = $embed->status === TicketEmbedForm::STATUS_LIVE
            ? TicketEmbedForm::STATUS_PAUSED
            : TicketEmbedForm::STATUS_LIVE;
        $embed->syncLegacyActive();
        $embed->save();

        $live = $embed->status === TicketEmbedForm::STATUS_LIVE;
        $this->formAudit->recordChange(
            $live ? 'admin.forms.embedding_resumed' : 'admin.forms.embedding_paused',
            $request->user(),
            ['status' => $beforeStatus],
            ['status' => $embed->status],
            [
                'form_key' => $form,
                'ticket_embed_form_id' => $embed->id,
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

<?php

namespace App\Http\Controllers\Admin;

use App\Core\Embed\AllowedOriginValidator;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubSettings;
use App\Core\Forms\FormHubTab;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Allowed websites and pause for always-on embedding (#1005, #1154).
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
        $beforeOrigins = $embed->normalisedOrigins();

        $payload = ['allowed_origins' => $origins];
        if (array_key_exists('embedding_enabled', $embed->getAttributes())) {
            $payload['embedding_enabled'] = true;
        }
        $embed->fill($payload)->save();

        $context = $this->auditContext($form, $embed);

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
        abort_unless(in_array($embed->status, [
            FormDefinition::STATUS_LIVE,
            FormDefinition::STATUS_PAUSED,
        ], true), 404);

        $beforeStatus = $embed->status;
        $embed->status = $embed->status === FormDefinition::STATUS_LIVE
            ? FormDefinition::STATUS_PAUSED
            : FormDefinition::STATUS_LIVE;
        if (method_exists($embed, 'syncLegacyActive')) {
            $embed->syncLegacyActive();
        }
        $embed->save();
        $this->syncHubStatus($form, (string) $embed->status);

        $live = $embed->status === FormDefinition::STATUS_LIVE;
        $this->formAudit->recordChange(
            $live ? 'admin.forms.embedding_resumed' : 'admin.forms.embedding_paused',
            $request->user(),
            ['status' => $beforeStatus],
            ['status' => $embed->status],
            $this->auditContext($form, $embed),
        );

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __($live
                ? 'admin.forms.embedding.resumed'
                : 'admin.forms.embedding.paused', ['name' => $embed->name]));
    }

    private function embedForm(FormRegistry $registry, string $form): Model
    {
        $definition = $registry->find($form);
        abort_if($definition === null || ! $definition->embeddable, 404);

        $embed = $this->settings->embedForm($form);
        abort_unless($embed instanceof Model, 404);
        abort_unless(method_exists($embed, 'embeddingIsEnabled') && method_exists($embed, 'normalisedOrigins'), 404);

        return $embed;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditContext(string $form, Model $embed): array
    {
        $context = ['form_key' => $form];
        if (str_starts_with($form, 'tickets.embed.')) {
            $context['ticket_embed_form_id'] = $embed->getKey();
        }
        if (str_starts_with($form, 'recruitment.form.')) {
            $context['recruitment_form_id'] = $embed->getKey();
        }
        if ($form === 'custom.contact-us' || str_starts_with($form, 'custom.form.')) {
            $context['custom_form_id'] = $embed->getKey();
        }

        return $context;
    }

    private function syncHubStatus(string $form, string $status): void
    {
        if (! in_array($form, ['tickets.open-a-ticket', 'custom.contact-us'], true)) {
            return;
        }

        FormHubSettings::query()->updateOrCreate(
            ['form_key' => $form],
            ['status' => $status],
        );
    }
}

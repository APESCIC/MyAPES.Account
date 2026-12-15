<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\FormHubTab;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubSettingsService;
use App\Support\Theme\EmbedTheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Per-form embed skin and mode (#1007).
 */
class AdminFormEmbedThemeController extends Controller
{
    public function __construct(
        private readonly FormHubSettingsService $settings,
        private readonly FormHubAudit $formAudit,
    ) {}

    public function update(Request $request, FormRegistry $registry, string $form): RedirectResponse
    {
        $definition = $registry->find($form);
        abort_if($definition === null || ! $definition->embeddable, 404);

        $embed = $this->settings->embedForm($form);
        abort_unless($embed instanceof Model, 404);

        $validated = $request->validate([
            'theme_skin' => ['required', 'string', Rule::in(array_keys(EmbedTheme::skins()))],
            'theme_mode' => ['required', 'string', Rule::in(EmbedTheme::modes())],
        ]);

        $before = $embed->only(['theme_skin', 'theme_mode']);
        $embed->fill([
            'theme_skin' => $validated['theme_skin'],
            'theme_mode' => $validated['theme_mode'],
        ])->save();

        $after = $embed->only(['theme_skin', 'theme_mode']);
        if ($before !== $after) {
            $context = ['form_key' => $form];
            if (str_starts_with($form, 'tickets.embed.')) {
                $context['ticket_embed_form_id'] = $embed->getKey();
            }
            if (str_starts_with($form, 'recruitment.form.')) {
                $context['recruitment_form_id'] = $embed->getKey();
            }
            $this->formAudit->recordChange('admin.forms.embed_theme_updated', $request->user(), $before, $after, $context);
        }

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => FormHubTab::EMBEDDING])
            ->with('status', __('admin.forms.embedding.theme_saved'));
    }
}

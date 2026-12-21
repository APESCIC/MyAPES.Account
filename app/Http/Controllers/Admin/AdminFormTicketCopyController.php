<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\TicketServiceConfiguration;

/**
 * Copy, rename, pause and delete ticket form copies from the Forms hub (#993).
 */
class AdminFormTicketCopyController extends Controller
{
    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubAudit $formAudit,
    ) {}

    public function copy(Request $request, string $form): RedirectResponse
    {
        abort_unless(in_array($form, ['tickets.open-a-ticket'], true) || str_starts_with($form, 'tickets.embed.'), 404);

        $source = $this->sourceEmbedForm($form);
        if (! $request->filled('name')) {
            $sourceName = $source?->name ?? 'Open a ticket';
            $request->merge([
                'name' => mb_substr('Copy of '.$sourceName, 0, 120),
            ]);
        }
        if (! is_array($request->input('enabled_services')) || $request->input('enabled_services') === []) {
            $request->merge([
                'enabled_services' => $source?->enabled_services ?? TicketEmbedForm::DEFAULT_SERVICES,
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'enabled_services' => ['required', 'array', 'min:1'],
            'enabled_services.*' => ['string', Rule::in(TicketEmbedForm::DEFAULT_SERVICES)],
            'confirmation_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $origins = $source?->allowed_origins ?? $this->defaultOrigins();

        $copy = TicketEmbedForm::query()->create([
            'name' => $validated['name'],
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => false,
            'status' => TicketEmbedForm::STATUS_DRAFT,
            'enabled_services' => array_values(array_unique($validated['enabled_services'])),
            'allowed_origins' => $origins,
            'confirmation_text' => $validated['confirmation_text'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $this->formAudit->record('admin.forms.ticket_copy_created', $request->user(), [
            'source_form_key' => $form,
            'ticket_embed_form_id' => $copy->id,
            'name' => $copy->name,
        ]);

        return redirect()
            ->route('admin.forms.show', 'tickets.embed.'.$copy->id)
            ->with('status', __('admin.forms.copies.created', ['name' => $copy->name]));
    }

    public function update(Request $request, string $form): RedirectResponse
    {
        $embed = $this->requireEmbedForm($form);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'enabled_services' => ['required', 'array', 'min:1'],
            'enabled_services.*' => ['string', Rule::in(TicketEmbedForm::DEFAULT_SERVICES)],
            'confirmation_text' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = $embed->only(['name', 'enabled_services', 'confirmation_text']);
        $embed->fill([
            'name' => $validated['name'],
            'enabled_services' => array_values(array_unique($validated['enabled_services'])),
            'confirmation_text' => $validated['confirmation_text'] ?? null,
        ])->save();

        $this->formAudit->record('admin.forms.ticket_copy_updated', $request->user(), [
            'ticket_embed_form_id' => $embed->id,
            'name' => $embed->name,
            'before' => $before,
            'after' => $embed->only(['name', 'enabled_services', 'confirmation_text']),
        ]);

        return redirect()
            ->route('admin.forms.show', $form)
            ->with('status', __('admin.forms.copies.updated', ['name' => $embed->name]));
    }

    public function pause(Request $request, string $form): RedirectResponse
    {
        $embed = $this->requireEmbedForm($form);
        $beforeStatus = $embed->status;
        $embed->forceFill([
            'status' => $embed->status === TicketEmbedForm::STATUS_LIVE
                ? TicketEmbedForm::STATUS_PAUSED
                : TicketEmbedForm::STATUS_LIVE,
        ]);
        $embed->syncLegacyActive();
        $embed->save();

        $live = $embed->status === TicketEmbedForm::STATUS_LIVE;
        $this->formAudit->record(
            $live ? 'admin.forms.ticket_copy_resumed' : 'admin.forms.ticket_copy_paused',
            $request->user(),
            [
                'ticket_embed_form_id' => $embed->id,
                'status' => $embed->status,
                'before_status' => $beforeStatus,
            ],
        );

        return redirect()
            ->route('admin.forms.show', $form)
            ->with('status', __($live
                ? 'admin.forms.copies.resumed'
                : 'admin.forms.copies.paused', ['name' => $embed->name]));
    }

    public function destroy(Request $request, string $form): RedirectResponse
    {
        abort_unless($this->formsAccess->canUseFullFormsAdmin($request->user()), 403);
        abort_if(app(DefaultFormInstaller::class)->isDefaultKey($form), 403);

        $embed = $this->requireEmbedForm($form);
        $name = $embed->name;

        $validated = $request->validate([
            'confirm_name' => ['required', 'string', 'max:120'],
        ]);
        abort_if($validated['confirm_name'] !== $embed->name, 422);

        $this->formAudit->record('admin.forms.ticket_copy_deleted', $request->user(), [
            'ticket_embed_form_id' => $embed->id,
            'name' => $name,
        ]);

        $embed->delete();

        return redirect()
            ->route('admin.forms.index')
            ->with('status', __('admin.forms.copies.deleted', ['name' => $name]));
    }

    private function requireEmbedForm(string $formKey): TicketEmbedForm
    {
        abort_unless(str_starts_with($formKey, 'tickets.embed.'), 404);
        $id = (int) substr($formKey, strlen('tickets.embed.'));

        return TicketEmbedForm::query()->findOrFail($id);
    }

    private function sourceEmbedForm(string $formKey): ?TicketEmbedForm
    {
        if (! str_starts_with($formKey, 'tickets.embed.')) {
            return null;
        }
        $id = (int) substr($formKey, strlen('tickets.embed.'));

        return TicketEmbedForm::query()->find($id);
    }

    /**
     * @return list<string>
     */
    private function defaultOrigins(): array
    {
        $app = rtrim((string) config('app.url'), '/');

        return array_values(array_unique(array_filter([
            $app,
            'https://myapes-account.test',
            'http://myapes-account.test',
            'https://www.apes.org.uk',
            'https://apes.org.uk',
        ])));
    }
}

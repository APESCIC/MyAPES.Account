<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubSettings;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Forms\DefaultFormInstaller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Pause, rename and copy default starter forms (#1152).
 */
class AdminFormDefaultController extends Controller
{
    public function __construct(
        private readonly FormHubAudit $formAudit,
        private readonly DefaultFormInstaller $defaults,
        private readonly AdminFormTicketCopyController $ticketCopies,
    ) {}

    public function copy(Request $request, string $form): RedirectResponse
    {
        if ($form === DefaultFormInstaller::TICKET_KEY || str_starts_with($form, 'tickets.embed.')) {
            return $this->ticketCopies->copy($request, $form);
        }

        $definition = app(FormRegistry::class)->find($form);
        abort_if($definition === null, 404);

        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            $name = mb_substr('Copy of '.$definition->name, 0, 120);
        }

        if (str_starts_with($form, 'recruitment.form.')) {
            $source = RecruitmentForm::query()->findOrFail((int) substr($form, strlen('recruitment.form.')));
            $copy = RecruitmentForm::query()->create([
                'name' => $name,
                'kind' => $source->kind,
                'public_key' => RecruitmentForm::newPublicKey(),
                'signing_secret' => RecruitmentForm::newSigningSecret(),
                'status' => RecruitmentForm::STATUS_DRAFT,
                'embedding_enabled' => false,
                'allowed_origins' => $source->allowed_origins ?? [],
                'honeypot_enabled' => $source->honeypot_enabled,
                'min_fill_enabled' => $source->min_fill_enabled,
                'consent_text' => $source->consent_text,
                'confirmation_text' => $source->confirmation_text,
                'recruitment_role_id' => $source->recruitment_role_id,
                'created_by' => $request->user()->id,
            ]);

            $this->formAudit->record('admin.forms.default_copied', $request->user(), [
                'source_form_key' => $form,
                'form_key' => $copy->registryKey(),
                'name' => $copy->name,
            ]);

            return redirect()
                ->route('admin.forms.show', $copy->registryKey())
                ->with('status', __('admin.forms.copies.created', ['name' => $copy->name]));
        }

        abort_unless(
            $form === DefaultFormInstaller::CONTACT_KEY
            || str_starts_with($form, 'custom.form.')
            || $form === DefaultFormInstaller::BOOKINGS_KEY,
            404,
        );

        $source = $this->customSource($form);
        $copy = CustomForm::query()->create([
            'name' => $name,
            'status' => CustomForm::STATUS_DRAFT,
            'is_default' => false,
            'public_key' => CustomForm::newPublicKey(),
            'allowed_origins' => $source?->allowed_origins ?? [],
            'confirmation_text' => $source?->confirmation_text,
            'consent_text' => $source?->consent_text,
            'created_by' => $request->user()->id,
        ]);
        foreach ($source?->fields ?? [] as $field) {
            $copy->fields()->create($field->only([
                'type', 'label', 'name', 'help_text', 'required', 'options', 'sort_order',
            ]));
        }

        $this->formAudit->record('admin.forms.default_copied', $request->user(), [
            'source_form_key' => $form,
            'form_key' => 'custom.form.'.$copy->id,
            'name' => $copy->name,
        ]);

        return redirect()
            ->route('admin.forms.show', 'custom.form.'.$copy->id)
            ->with('status', __('admin.forms.copies.created', ['name' => $copy->name]));
    }

    public function pause(Request $request, string $form): RedirectResponse
    {
        $definition = app(FormRegistry::class)->find($form);
        abort_if($definition === null, 404);

        if (str_starts_with($form, 'recruitment.form.')) {
            return app(AdminFormRecruitmentFormController::class)->pause($request, $form);
        }

        if (str_starts_with($form, 'tickets.embed.')) {
            return app(AdminFormTicketCopyController::class)->pause($request, $form);
        }

        abort_unless($definition->isDefault || str_starts_with($form, 'custom.form.'), 404);

        $next = $definition->status === FormDefinition::STATUS_PAUSED
            ? FormDefinition::STATUS_LIVE
            : FormDefinition::STATUS_PAUSED;

        if ($form === DefaultFormInstaller::CONTACT_KEY || str_starts_with($form, 'custom.form.')) {
            $record = $this->customRecord($form);
            abort_if($record === null, 404);
            $record->forceFill(['status' => $next])->save();
        }

        FormHubSettings::query()->updateOrCreate(
            ['form_key' => $form],
            ['status' => $next, 'is_default' => $definition->isDefault],
        );

        if ($form === DefaultFormInstaller::TICKET_KEY) {
            TicketEmbedForm::syncOpenTicketStatus($next);
        }

        $this->formAudit->record(
            $next === FormDefinition::STATUS_LIVE ? 'admin.forms.default_resumed' : 'admin.forms.default_paused',
            $request->user(),
            ['form_key' => $form, 'status' => $next],
        );

        return redirect()
            ->route('admin.forms.show', $form)
            ->with('status', __($next === FormDefinition::STATUS_LIVE
                ? 'admin.forms.copies.resumed'
                : 'admin.forms.copies.paused', ['name' => $definition->name]));
    }

    public function rename(Request $request, string $form): RedirectResponse
    {
        $definition = app(FormRegistry::class)->find($form);
        abort_if($definition === null, 404);
        abort_if($definition->isDefault, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        if (str_starts_with($form, 'custom.form.')) {
            $record = $this->customRecord($form);
            abort_if($record === null, 404);
            $record->forceFill(['name' => $validated['name']])->save();
        } elseif (str_starts_with($form, 'recruitment.form.')) {
            $record = RecruitmentForm::query()->findOrFail((int) substr($form, strlen('recruitment.form.')));
            $record->forceFill(['name' => $validated['name']])->save();
        } elseif (str_starts_with($form, 'tickets.embed.')) {
            $record = TicketEmbedForm::query()->findOrFail((int) substr($form, strlen('tickets.embed.')));
            $record->forceFill(['name' => $validated['name']])->save();
        } else {
            abort(404);
        }

        return redirect()
            ->route('admin.forms.show', $form)
            ->with('status', __('admin.forms.copies.updated', ['name' => $validated['name']]));
    }

    public function destroy(Request $request, string $form): RedirectResponse
    {
        $definition = app(FormRegistry::class)->find($form);
        abort_if($definition === null, 404);
        abort_if($definition->isDefault || $this->defaults->isDefaultKey($form), 403);

        if (str_starts_with($form, 'custom.form.')) {
            $record = $this->customRecord($form);
            abort_if($record === null, 404);
            $record->delete();
        } else {
            abort(404);
        }

        return redirect()
            ->route('admin.forms.index')
            ->with('status', __('admin.forms.copies.deleted', ['name' => $definition->name]));
    }

    private function customSource(string $form): ?CustomForm
    {
        if ($form === DefaultFormInstaller::BOOKINGS_KEY) {
            return null;
        }

        return $this->customRecord($form);
    }

    private function customRecord(string $form): ?CustomForm
    {
        if ($form === DefaultFormInstaller::CONTACT_KEY) {
            return CustomForm::query()->where('is_default', true)->orderBy('id')->first();
        }

        if (! str_starts_with($form, 'custom.form.')) {
            return null;
        }

        return CustomForm::query()->find((int) substr($form, strlen('custom.form.')));
    }
}

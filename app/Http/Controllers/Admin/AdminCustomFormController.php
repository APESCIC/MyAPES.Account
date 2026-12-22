<?php

namespace App\Http\Controllers\Admin;

use App\Core\Forms\CustomForm;
use App\Core\Forms\CustomFormField;
use App\Core\Forms\CustomFormSubmission;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubAudit;
use App\Services\Admin\FormHubAuthorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Custom form builder, publish and CSV export (#1153).
 */
class AdminCustomFormController extends Controller
{
    public function __construct(
        private readonly FormHubAuthorization $formsAccess,
        private readonly FormHubAudit $formAudit,
    ) {}

    public function storeField(Request $request, string $form): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        $validated = $this->validateField($request);
        $order = (int) $record->fields()->max('sort_order') + 1;

        $field = $record->fields()->create([
            'type' => $validated['type'],
            'label' => $validated['label'],
            'name' => $this->uniqueName($record, $validated['label']),
            'help_text' => $validated['help_text'] ?? null,
            'required' => $request->boolean('required'),
            'options' => $this->options($validated),
            'sort_order' => $order,
        ]);

        $this->formAudit->record('admin.forms.custom_field_added', $request->user(), [
            'form_key' => $form,
            'field_id' => $field->id,
            'type' => $field->type,
        ]);

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'fields'])
            ->with('status', __('admin.forms.custom.field_added'));
    }

    public function updateField(Request $request, string $form, int $field): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        $row = $this->requireField($record, $field);
        $validated = $this->validateField($request);

        $row->forceFill([
            'type' => $validated['type'],
            'label' => $validated['label'],
            'help_text' => $validated['help_text'] ?? null,
            'required' => $request->boolean('required'),
            'options' => $this->options($validated),
        ])->save();

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'fields'])
            ->with('status', __('admin.forms.custom.field_saved'));
    }

    public function destroyField(Request $request, string $form, int $field): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        $this->requireField($record, $field)->delete();

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'fields'])
            ->with('status', __('admin.forms.custom.field_removed'));
    }

    public function moveField(Request $request, string $form, int $field): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        $row = $this->requireField($record, $field);
        $direction = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ])['direction'];

        $swap = $record->fields()
            ->when(
                $direction === 'up',
                fn ($query) => $query->where('sort_order', '<', $row->sort_order)->orderByDesc('sort_order'),
                fn ($query) => $query->where('sort_order', '>', $row->sort_order)->orderBy('sort_order'),
            )
            ->first();

        if ($swap !== null) {
            $current = $row->sort_order;
            $row->forceFill(['sort_order' => $swap->sort_order])->save();
            $swap->forceFill(['sort_order' => $current])->save();
        }

        return redirect()->route('admin.forms.show', ['form' => $form, 'tab' => 'fields']);
    }

    public function updateSettings(Request $request, string $form): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        $validated = $request->validate([
            'confirmation_text' => ['nullable', 'string', 'max:2000'],
            'consent_text' => ['nullable', 'string', 'max:5000'],
        ]);
        $record->forceFill($validated)->save();

        return redirect()
            ->route('admin.forms.show', ['form' => $form, 'tab' => 'fields'])
            ->with('status', __('admin.forms.custom.settings_saved'));
    }

    public function publish(Request $request, string $form): RedirectResponse
    {
        $record = $this->requireCustom($request, $form);
        abort_unless($record->status === CustomForm::STATUS_DRAFT, 404);
        if ($record->fields()->count() === 0) {
            return back()->withErrors(['fields' => __('admin.forms.custom.needs_field')]);
        }

        $record->forceFill(['status' => CustomForm::STATUS_LIVE])->save();
        $this->formAudit->record('admin.forms.custom_published', $request->user(), [
            'form_key' => $form,
            'name' => $record->name,
        ]);

        return redirect()
            ->route('admin.forms.show', $form)
            ->with('status', __('admin.forms.custom.published', ['name' => $record->name]));
    }

    public function export(Request $request, string $form): StreamedResponse
    {
        $record = $this->requireCustom($request, $form);
        $fields = $record->fields;
        $filename = Str::slug($record->name).'-submissions.csv';

        return response()->streamDownload(function () use ($record, $fields): void {
            $out = fopen('php://output', 'w');
            $header = ['Submitted at'];
            foreach ($fields as $field) {
                $header[] = $field->label;
            }
            fputcsv($out, $header);

            $record->submissions()->orderBy('id')->each(function (CustomFormSubmission $submission) use ($out, $fields): void {
                $row = [$submission->submitted_at?->timezone(config('app.timezone'))->format('Y-m-d H:i')];
                foreach ($fields as $field) {
                    $value = $submission->answers[$field->name] ?? '';
                    $row[] = is_array($value) ? implode('; ', $value) : (string) $value;
                }
                fputcsv($out, $row);
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function requireCustom(Request $request, string $form): CustomForm
    {
        abort_unless($this->formsAccess->canAccess($request->user()), 403);
        abort_if(app(FormRegistry::class)->find($form) === null, 404);

        $record = $form === 'custom.contact-us'
            ? CustomForm::query()->where('is_default', true)->orderBy('id')->first()
            : (str_starts_with($form, 'custom.form.')
                ? CustomForm::query()->find((int) substr($form, strlen('custom.form.')))
                : null);

        abort_if($record === null || $record->form_type === CustomForm::TYPE_BOOKINGS, 404);

        return $record;
    }

    private function requireField(CustomForm $form, int $field): CustomFormField
    {
        return $form->fields()->whereKey($field)->firstOrFail();
    }

    /**
     * @return array{type: string, label: string, help_text?: string|null, options_text?: string|null}
     */
    private function validateField(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(CustomFormField::TYPES)],
            'label' => ['required', 'string', 'max:160'],
            'help_text' => ['nullable', 'string', 'max:500'],
            'options_text' => ['nullable', 'string', 'max:2000'],
            'required' => ['sometimes', 'boolean'],
        ], [
            'label.required' => __('validation.required', ['attribute' => __('admin.forms.custom.label')]),
            'type.required' => __('validation.required', ['attribute' => __('admin.forms.custom.type')]),
        ]);
    }

    /**
     * @param  array{type: string, options_text?: string|null}  $validated
     * @return list<string>|null
     */
    private function options(array $validated): ?array
    {
        if (! in_array($validated['type'], [CustomFormField::TYPE_SINGLE_CHOICE, CustomFormField::TYPE_MULTIPLE_CHOICE], true)) {
            return null;
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) ($validated['options_text'] ?? '')) ?: [];
        $options = array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));

        return $options === [] ? ['Option 1'] : $options;
    }

    private function uniqueName(CustomForm $form, string $label): string
    {
        $base = Str::slug($label, '_') ?: 'field';
        $name = $base;
        $i = 2;
        while ($form->fields()->where('name', $name)->exists()) {
            $name = $base.'_'.$i;
            $i++;
        }

        return $name;
    }
}

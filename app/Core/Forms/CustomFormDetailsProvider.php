<?php

namespace App\Core\Forms;

use Illuminate\Support\Facades\Schema;

/**
 * Field list for custom forms on Admin → Forms (#1153).
 */
final class CustomFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return $formKey === 'custom.contact-us' || str_starts_with($formKey, 'custom.form.');
    }

    public function fields(string $formKey): array
    {
        if (! Schema::hasTable('custom_form_fields')) {
            return [];
        }

        $form = $this->form($formKey);
        if ($form === null) {
            return [];
        }

        return $form->fields
            ->map(static fn (CustomFormField $field): FormField => new FormField(
                name: $field->name,
                label: $field->label,
                required: $field->required,
                note: $field->help_text,
            ))
            ->all();
    }

    private function form(string $formKey): ?CustomForm
    {
        if ($formKey === 'custom.contact-us') {
            return CustomForm::query()->where('is_default', true)->orderBy('id')->first();
        }

        return CustomForm::query()->find((int) substr($formKey, strlen('custom.form.')));
    }
}

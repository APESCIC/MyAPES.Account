<?php

namespace Plugins\Recruitment\Forms;

use App\Core\Forms\FormField;
use App\Core\Forms\FormHubDetailsProvider;
use Plugins\Recruitment\Models\RecruitmentForm;

/**
 * Read-only fields for a hub-managed volunteer form. Role questions stay on the vacancy.
 */
final class RecruitmentFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return str_starts_with($formKey, 'recruitment.form.');
    }

    public function fields(string $formKey): array
    {
        $fields = [
            new FormField(
                'statement',
                __('recruitment::public.show.blade.why_are_you_interested'),
                true,
            ),
            new FormField(
                'registration_consent',
                __('recruitment::embed.consent_legend'),
                true,
            ),
        ];

        $id = (int) substr($formKey, strlen('recruitment.form.'));
        $form = $id > 0
            ? RecruitmentForm::query()->with('recruitmentRole.questions')->find($id)
            : null;

        foreach ($form?->recruitmentRole?->questions ?? [] as $question) {
            $fields[] = new FormField(
                'answers.'.$question->id,
                $question->label,
                (bool) $question->required,
                $question->help_text !== null && $question->help_text !== ''
                    ? (string) $question->help_text
                    : null,
            );
        }

        return $fields;
    }
}

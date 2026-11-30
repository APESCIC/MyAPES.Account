<?php

namespace Plugins\Recruitment\Forms;

use App\Core\Forms\FormField;
use App\Core\Forms\FormHubDetailsProvider;

final class RecruitmentJobApplicationFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return $formKey === 'recruitment.job-application';
    }

    public function fields(string $formKey): array
    {
        return [
            new FormField(
                'statement',
                __('recruitment::public.show.blade.why_are_you_interested'),
                true,
            ),
            new FormField(
                'answers[]',
                __('admin.forms.fields.vacancy_questions'),
                false,
                __('admin.forms.fields.vacancy_questions_help'),
            ),
        ];
    }
}
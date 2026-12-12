<?php

namespace Plugins\Recruitment\Forms;

use Illuminate\Http\Request;
use Plugins\Recruitment\Models\RecruitmentRole;

/**
 * Shared statement, vacancy-question and consent rules for public apply and embed.
 */
final class RecruitmentApplicationRules
{
    /**
     * @return array<string, mixed>
     */
    public function validate(Request $request, RecruitmentRole $role, bool $requireConsent): array
    {
        $questions = $role->questions()->get();
        $rules = [
            'statement' => ['required', 'string', 'max:5000'],
            'answers' => ['nullable', 'array'],
        ];
        $attributes = [];
        $messages = [];

        foreach ($questions as $question) {
            $rules['answers.'.$question->id] = [
                $question->required ? 'required' : 'nullable',
                'string',
                'max:'.$question->maxLength(),
            ];
            $attributes['answers.'.$question->id] = $question->label;
        }

        if ($requireConsent) {
            $rules['registration_consent'] = ['accepted'];
            $messages['registration_consent.accepted'] = __('recruitment::public.validation.consent');
        }

        return $request->validate($rules, $messages, $attributes);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<array{question_id: int, label: string, answer: string}>|null
     */
    public function answers(RecruitmentRole $role, array $validated): ?array
    {
        $answers = [];
        foreach ($role->questions()->get() as $question) {
            $answer = trim((string) ($validated['answers'][$question->id] ?? ''));
            if ($answer !== '') {
                $answers[] = [
                    'question_id' => $question->id,
                    'label' => $question->label,
                    'answer' => $answer,
                ];
            }
        }

        return $answers === [] ? null : $answers;
    }
}

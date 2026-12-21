<?php

namespace App\Http\Controllers;

use App\Core\BotProtection\BotProtection;
use App\Core\Forms\CustomForm;
use App\Core\Forms\CustomFormField;
use App\Core\Forms\CustomFormSubmission;
use App\Core\Forms\FormHubSettings;
use App\Services\Admin\FormHubSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public custom forms (#1153).
 */
class PublicCustomFormController extends Controller
{
    public function show(string $publicKey): View
    {
        $form = $this->form($publicKey);
        if ($form->status === CustomForm::STATUS_PAUSED) {
            return view('forms.paused', ['name' => $form->name]);
        }
        abort_unless($form->isPubliclyOpen(), 404);

        return view('forms.custom', [
            'form' => $form,
            'fields' => $form->fields,
            'consent' => $this->consent($form),
        ]);
    }

    public function submit(Request $request, string $publicKey, BotProtection $botProtection): RedirectResponse|View
    {
        $form = $this->form($publicKey);
        if ($form->status === CustomForm::STATUS_PAUSED) {
            return view('forms.paused', ['name' => $form->name]);
        }
        abort_unless($form->isPubliclyOpen(), 404);

        $settings = FormHubSettings::query()->find($form->registryKey());
        $honeypot = $form->honeypot_enabled ?? $settings?->honeypot_enabled;
        $minFill = $form->min_fill_enabled ?? $settings?->min_fill_enabled;
        if ($honeypot === false) {
            $request->attributes->set('bot_protection.skip_honeypot', true);
        }
        if ($minFill === false) {
            $request->attributes->set('bot_protection.skip_min_fill', true);
        }
        $botProtection->check($request, BotProtection::CUSTOM);

        $rules = [];
        foreach ($form->fields as $field) {
            $rules[$field->name] = $this->rulesFor($field);
            if ($field->type === CustomFormField::TYPE_MULTIPLE_CHOICE) {
                $rules[$field->name.'.*'] = ['string', 'max:160'];
            }
        }
        if ($this->consent($form) !== '') {
            $rules['consent'] = ['accepted'];
        }

        $validated = $request->validate($rules);
        $answers = [];
        $email = null;
        foreach ($form->fields as $field) {
            $value = $validated[$field->name] ?? ($field->type === CustomFormField::TYPE_CHECKBOX ? false : null);
            if ($field->type === CustomFormField::TYPE_CHECKBOX) {
                $value = $request->boolean($field->name) ? __('forms.custom.yes') : __('forms.custom.no');
            }
            $answers[$field->name] = $value;
            if ($email === null && $field->type === CustomFormField::TYPE_EMAIL && is_string($value) && $value !== '') {
                $email = $value;
            }
        }

        CustomFormSubmission::query()->create([
            'custom_form_id' => $form->id,
            'answers' => $answers,
            'submitter_email' => $email,
            'submitted_at' => now(),
        ]);

        return redirect()
            ->route('custom-forms.show', $form->public_key)
            ->with('status', $form->confirmation_text ?: __('forms.custom.thanks'));
    }

    private function form(string $publicKey): CustomForm
    {
        $form = CustomForm::query()->where('public_key', $publicKey)->first();
        abort_if($form === null, 404);

        return $form;
    }

    private function consent(CustomForm $form): string
    {
        $hub = app(FormHubSettingsService::class)->row($form->registryKey());
        $text = trim((string) ($form->consent_text ?: $hub?->consent_text));

        return $text;
    }

    /**
     * @return list<string>
     */
    private function rulesFor(CustomFormField $field): array
    {
        $rules = [$field->required ? 'required' : 'nullable'];

        return match ($field->type) {
            CustomFormField::TYPE_EMAIL => [...$rules, 'email', 'max:255'],
            CustomFormField::TYPE_PHONE => [...$rules, 'string', 'max:40'],
            CustomFormField::TYPE_LONG_MESSAGE => [...$rules, 'string', 'max:5000'],
            CustomFormField::TYPE_DATE => [...$rules, 'date'],
            CustomFormField::TYPE_CHECKBOX => $field->required ? ['accepted'] : ['sometimes', 'boolean'],
            CustomFormField::TYPE_SINGLE_CHOICE => [...$rules, 'string', Rule::in($field->options ?? [])],
            CustomFormField::TYPE_MULTIPLE_CHOICE => $field->required ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            default => [...$rules, 'string', 'max:255'],
        };
    }
}

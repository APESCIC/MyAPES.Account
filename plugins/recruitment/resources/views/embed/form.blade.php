@php
    $preview = (bool) ($preview ?? false);
    $themeSkin = $themeSkin ?? 'glassy';
    $themeMode = $themeMode ?? 'match';
    $shownConsent = $consentText ?? $form->consentWording();
    $shownConfirmation = $confirmationText ?? null;
    $questions = $role?->questions ?? collect();
@endphp
<x-recruitment::embed.layout :parent-origin="$parentOrigin" :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="__('recruitment::embed.title')">
    @if ($preview)
        <p role="status" data-embed-preview-banner>{{ __('recruitment::embed.preview_banner') }}</p>
        @if (filled($shownConfirmation))
            <p data-preview-confirmation>{{ $shownConfirmation }}</p>
        @endif
    @endif
    <h1>{{ __('recruitment::embed.title') }}</h1>
    @if ($role)
        <p class="muted">{{ $role->title }}</p>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" id="embed-error-summary" role="alert" tabindex="-1" aria-labelledby="embed-error-heading">
            <h2 id="embed-error-heading">{{ __('recruitment::embed.errors_heading') }}</h2>
            <ul>
                @foreach ($errors->getMessages() as $field => $messages)
                    @foreach ($messages as $message)
                        @php
                            $errorTarget = str_starts_with((string) $field, 'answers.')
                                ? 'answer_'.substr((string) $field, strlen('answers.'))
                                : $field;
                        @endphp
                        <li><a href="#{{ $errorTarget }}">{{ $message }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    @if ($blocked ?? false)
        <p role="status">{{ __('recruitment::embed.staff_blocked') }}</p>
    @else
        <form id="embed-form" method="post" action="{{ $storeUrl }}" class="stacked-form" data-recruitment-embed-form novalidate>
            @if ($preview)
                @csrf
                <input type="hidden" name="preview_token" value="{{ $token }}">
                <input type="hidden" name="theme_skin" value="{{ $themeSkin }}">
                <input type="hidden" name="theme_mode" value="{{ $themeMode }}">
                <input type="hidden" name="confirmation_text" value="{{ $shownConfirmation }}">
                <input type="hidden" name="consent_text" value="{{ $shownConsent }}">
            @else
                <input type="hidden" id="embed_token" name="embed_token" value="{{ $token }}">
                <input type="hidden" id="embed_submit_token" name="embed_submit_token" value="{{ $submitToken ?? '' }}">
                <input type="hidden" id="parent_origin" name="parent_origin" value="{{ $parentOrigin }}">
            @endif

            <p>
                <label for="statement">{{ __('recruitment::public.show.blade.why_are_you_interested') }}</label>
                <textarea id="statement" name="statement" required maxlength="5000" @error('statement') aria-invalid="true" aria-describedby="statement-error" @enderror>{{ old('statement') }}</textarea>
                @error('statement')
                    <p class="sg-field__error" id="statement-error">{{ $message }}</p>
                @enderror
            </p>

            @foreach ($questions as $question)
                <p>
                    <label for="answer_{{ $question->id }}">
                        {{ $question->label }}
                        @if ($question->required)
                            <span aria-hidden="true">*</span>
                        @endif
                    </label>
                    @if ($question->help_text)
                        <span class="muted" id="answer_{{ $question->id }}_help">{{ $question->help_text }}</span>
                    @endif
                    @if ($question->answer_type === \Plugins\Recruitment\Models\RecruitmentRoleQuestion::TYPE_LONG)
                        <textarea id="answer_{{ $question->id }}" name="answers[{{ $question->id }}]" maxlength="{{ $question->maxLength() }}" @required($question->required) @if($question->help_text) aria-describedby="answer_{{ $question->id }}_help" @endif @error('answers.'.$question->id) aria-invalid="true" @enderror>{{ old('answers.'.$question->id) }}</textarea>
                    @else
                        <input id="answer_{{ $question->id }}" name="answers[{{ $question->id }}]" value="{{ old('answers.'.$question->id) }}" maxlength="{{ $question->maxLength() }}" @required($question->required) @if($question->help_text) aria-describedby="answer_{{ $question->id }}_help" @endif @error('answers.'.$question->id) aria-invalid="true" @enderror>
                    @endif
                    @error('answers.'.$question->id)
                        <span class="sg-field__error">{{ $message }}</span>
                    @enderror
                </p>
            @endforeach

            <fieldset>
                <legend>{{ __('recruitment::embed.consent_legend') }}</legend>
                <p>
                    <label for="registration_consent">
                        <input
                            id="registration_consent"
                            type="checkbox"
                            name="registration_consent"
                            value="1"
                            @checked(old('registration_consent'))
                            required
                            @error('registration_consent') aria-invalid="true" aria-describedby="registration_consent_error" @enderror
                        >
                        <span>
                            {{ $shownConsent }}
                            <a href="{{ $privacyNoticeUrl }}" target="_blank" rel="noopener noreferrer">
                                {{ __('recruitment::embed.privacy_link') }}
                                <span class="visually-hidden">{{ __('recruitment::embed.opens_new_tab') }}</span>
                            </a>.
                            @if ($showRecaptchaNote ?? false)
                                {{ __('recruitment::embed.recaptcha_note') }}
                            @endif
                        </span>
                    </label>
                    @error('registration_consent')
                        <span class="sg-field__error" id="registration_consent_error">{{ $message }}</span>
                    @enderror
                </p>
            </fieldset>

            @unless ($preview)
                <x-bot-protection :form="\App\Core\BotProtection\BotProtection::RECRUITMENT" />
            @endunless

            @if ($preview || ($signedIn ?? false))
                <p class="actions">
                    <button type="submit">{{ __('recruitment::embed.submit') }}</button>
                </p>
            @else
                <p>{{ __('recruitment::embed.sign_in_to_send') }}</p>
            @endif
        </form>
    @endif
</x-recruitment::embed.layout>

@php
    $preview = (bool) ($preview ?? false);
    $themeSkin = $themeSkin ?? 'glassy';
    $themeMode = $themeMode ?? 'match';
    $shownConsent = $consentText ?? ($form->consent_text ?? null);
    $shownConfirmation = $confirmationText ?? null;
@endphp
<x-tickets::embed.layout :parent-origin="$parentOrigin" :theme-skin="$themeSkin" :theme-mode="$themeMode">
    @if ($preview)
        <p role="status" data-embed-preview-banner>{{ __('tickets::embed.preview_banner') }}</p>
        @if (filled($shownConfirmation))
            <p data-preview-confirmation>{{ $shownConfirmation }}</p>
        @endif
    @endif
    <h1>{{ __('tickets::embed.title') }}</h1>
    @if ($registrationOpen ?? false)
        <p class="ticket-register-note" role="note" data-register-note>
            <strong>{{ __('tickets::embed.register_note_heading') }}</strong>
            {{ __('tickets::embed.register_note_body') }}
        </p>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" id="embed-error-summary" role="alert" tabindex="-1" aria-labelledby="embed-error-heading">
            <h2 id="embed-error-heading">{{ __('tickets::embed.errors_heading') }}</h2>
            <ul>
                @foreach ($errors->getMessages() as $field => $messages)
                    @foreach ($messages as $message)
                        <li><a href="#{{ $field }}">{{ $message }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    <form id="embed-form" method="post" action="{{ $storeUrl }}" data-myapes-embed-form data-ticket-create-form data-open-ticket-combined data-embed-credentials="omit" novalidate>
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

        <fieldset>
            <legend>{{ __('tickets::public.profile_heading') }}</legend>
            <div class="ticket-embed-fields">
                <p>
                    <label for="first_name">{{ __('tickets::public.fields.first_name') }}</label>
                    <input id="first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required maxlength="255" @error('first_name') aria-invalid="true" @enderror>
                </p>
                <p>
                    <label for="last_name">{{ __('tickets::public.fields.last_name') }}</label>
                    <input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required maxlength="255" @error('last_name') aria-invalid="true" @enderror>
                </p>
                <p>
                    <label for="date_of_birth">{{ __('tickets::public.fields.date_of_birth') }}</label>
                    <input id="date_of_birth" aria-describedby="date_of_birth_hint" name="date_of_birth" value="{{ old('date_of_birth') }}" placeholder="{{ __('tickets::public.fields.date_of_birth_placeholder') }}" inputmode="numeric" autocomplete="bday" required @error('date_of_birth') aria-invalid="true" @enderror>
                    <span class="muted" id="date_of_birth_hint">{{ __('tickets::public.fields.date_of_birth_hint') }}</span>
                </p>
                <p>
                    <label for="email">{{ __('tickets::public.fields.email') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" @error('email') aria-invalid="true" @enderror>
                </p>
                <p>
                    <label for="mobile_number">{{ __('tickets::public.fields.mobile_number') }}</label>
                    <input id="mobile_number" aria-describedby="mobile_hint" name="mobile_number" value="{{ old('mobile_number') }}" autocomplete="tel" placeholder="+447..." required maxlength="32" @error('mobile_number') aria-invalid="true" @enderror>
                    <span class="muted" id="mobile_hint">{{ __('tickets::public.fields.mobile_hint') }}</span>
                </p>
                <p>
                    <label for="address_line_1">{{ __('tickets::public.fields.address_line_1') }}</label>
                    <input id="address_line_1" name="address_line_1" value="{{ old('address_line_1') }}" autocomplete="address-line1" required maxlength="255" @error('address_line_1') aria-invalid="true" @enderror>
                </p>
                <p>
                    <label for="address_line_2">{{ __('tickets::public.fields.address_line_2') }}</label>
                    <input id="address_line_2" name="address_line_2" value="{{ old('address_line_2') }}" autocomplete="address-line2" maxlength="255">
                </p>
                <p>
                    <label for="town_city">{{ __('tickets::public.fields.town_city') }}</label>
                    <input id="town_city" name="town_city" value="{{ old('town_city') }}" autocomplete="address-level2" required maxlength="255" @error('town_city') aria-invalid="true" @enderror>
                </p>
                <p>
                    <label for="county">{{ __('tickets::public.fields.county') }}</label>
                    <input id="county" name="county" value="{{ old('county') }}" autocomplete="address-level1" maxlength="255">
                </p>
                <p>
                    <label for="postcode">{{ __('tickets::public.fields.postcode') }}</label>
                    <input id="postcode" name="postcode" value="{{ old('postcode') }}" autocomplete="postal-code" required maxlength="16" @error('postcode') aria-invalid="true" @enderror>
                </p>
            </div>
        </fieldset>

        <div class="ticket-embed-fields">
            <p>
                <label for="service">{{ __('tickets::public.service_label') }}</label>
                <select id="service" name="service" required data-open-ticket-service>
                    <option value="">{{ __('tickets::public.select_service') }}</option>
                    @foreach ($services as $service)
                        <option value="{{ $service['key'] }}" @selected(old('service') === $service['key'])>
                            {{ $service['label'] }}
                        </option>
                    @endforeach
                </select>
            </p>
            <p>
                <label for="service_area">{{ __('tickets::ui.index.blade.service_area') }}</label>
                <select id="service_area" name="service_area" required data-open-ticket-area data-category-parent>
                    <option value="">{{ __('tickets::public.select_area') }}</option>
                </select>
            </p>
            <p data-cic-fields hidden>
                <label for="sub_category">{{ __('tickets::ui.index.blade.subcategory') }}</label>
                <select id="sub_category" name="sub_category" data-category-child>
                    <option value="">{{ __('tickets::ui.index.blade.select_subcategory') }}</option>
                </select>
            </p>
            <p>
                <label for="priority">{{ __('tickets::ui.index.blade.priority') }}</label>
                <select id="priority" name="priority">
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority }}" @selected(old('priority', 'medium') === $priority)>
                            {{ \App\Support\WorkflowLabels::priority($priority) }}
                        </option>
                    @endforeach
                </select>
            </p>
            <p data-website-field hidden>
                <label for="affected_website_key">{{ __('tickets::ui.index.blade.affected_website') }}</label>
                <select id="affected_website_key" name="affected_website_key">
                    <option value="">{{ __('tickets::ui.index.blade.select_website') }}</option>
                    @foreach ($cicWebsites as $website)
                        <option value="{{ $website['key'] }}" @selected(old('affected_website_key') === $website['key'])>
                            {{ $website['label'] }}
                        </option>
                    @endforeach
                </select>
            </p>
        </div>
        <p>
            <label for="subject">{{ __('tickets::ui.index.blade.subject') }}</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="255" @error('subject') aria-invalid="true" @enderror>
        </p>
        <p>
            <label for="description">{{ __('tickets::ui.index.blade.description') }}</label>
            <textarea id="description" name="description" rows="6" required maxlength="10000" @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
        </p>
        <fieldset>
            <legend>{{ __('tickets::public.consent_legend') }}</legend>
            <p>
                <label class="ticket-embed-consent" for="registration_consent">
                    <input
                        id="registration_consent"
                        type="checkbox"
                        name="registration_consent"
                        value="1"
                        @checked(old('registration_consent'))
                        required
                        @error('registration_consent') aria-invalid="true" @enderror
                    >
                    <span>
                        @if (filled($shownConsent))
                            {{ $shownConsent }}
                        @endif
                        {{ ($registrationOpen ?? false) ? __('tickets::embed.consent_account_body') : __('tickets::embed.consent_body') }}
                        <a href="{{ $privacyNoticeUrl }}" target="_blank" rel="noopener noreferrer">{{ __('tickets::embed.privacy_link') }}</a>.
                        @unless ($preview)
                            {{ __('tickets::embed.recaptcha_note') }}
                        @endunless
                    </span>
                </label>
            </p>
        </fieldset>

        @unless ($preview)
            <div id="bot_protection">
                <x-bot-protection :form="\App\Core\BotProtection\BotProtection::TICKET_EMBED" />
            </div>
        @endunless

        <p>
            <button type="submit">{{ __('tickets::embed.submit') }}</button>
        </p>
    </form>

    @if ($errors->any())
        @push('embed_events')
            var summary = document.getElementById('embed-error-summary');
            if (summary) summary.focus();
        @endpush
    @endif

    @push('scripts')
        @include('tickets::public.combined-form-script', [
            'services' => $services,
            'cicGroups' => $cicGroups,
            'prefillService' => old('service'),
            'prefillArea' => old('service_area'),
            'oldSubCategory' => old('sub_category'),
        ])
    @endpush
</x-tickets::embed.layout>

@extends('layouts.app')

@section('title', __('tickets::public.title').' | '.__('workspace.app_name'))

@section('content')
    @php
        /** @var \Plugins\Tickets\GuestOpenTicketDraft $draft */
        $field = static function (string $name, mixed $default = null) use ($draft, $profileDefaults): mixed {
            return $draft->value(request(), $name, $profileDefaults[$name] ?? $default);
        };
    @endphp

    <div class="panel" data-public-open-ticket data-public-open-ticket-mode="{{ $mode }}">
        <h1>{{ __('tickets::public.title') }}</h1>
        @if($mode === 'staff')
            <p class="muted">{{ __('tickets::public.intro_staff') }}</p>
            <x-mascot-tip />
            <x-public-account-required only-staff-side />
        @else
            @if($showGuestSignUp)
                <p class="muted">{{ $registrationOpen ? __('tickets::public.intro_guest_form') : __('tickets::public.intro_guest_closed') }}</p>
                <div class="actions" data-guest-sign-in-panel>
                    <p><strong>{{ __('tickets::public.already_have_account') }}</strong></p>
                    <form method="post" action="{{ route('tickets.public.draft') }}" data-guest-sign-in-draft>
                        @csrf
                        <input type="hidden" name="service" data-draft-mirror="service" value="{{ $field('service', $prefillService) }}">
                        <input type="hidden" name="service_area" data-draft-mirror="service_area" value="{{ $field('service_area', $prefillArea) }}">
                        <input type="hidden" name="sub_category" data-draft-mirror="sub_category" value="{{ $field('sub_category') }}">
                        <input type="hidden" name="affected_website_key" data-draft-mirror="affected_website_key" value="{{ $field('affected_website_key') }}">
                        <input type="hidden" name="priority" data-draft-mirror="priority" value="{{ $field('priority', 'medium') }}">
                        <input type="hidden" name="subject" data-draft-mirror="subject" value="{{ $field('subject') }}">
                        <input type="hidden" name="description" data-draft-mirror="description" value="{{ $field('description') }}">
                        <input type="hidden" name="first_name" data-draft-mirror="first_name" value="{{ $field('first_name') }}">
                        <input type="hidden" name="last_name" data-draft-mirror="last_name" value="{{ $field('last_name') }}">
                        <input type="hidden" name="date_of_birth" data-draft-mirror="date_of_birth" value="{{ $field('date_of_birth') }}">
                        <input type="hidden" name="address_line_1" data-draft-mirror="address_line_1" value="{{ $field('address_line_1') }}">
                        <input type="hidden" name="address_line_2" data-draft-mirror="address_line_2" value="{{ $field('address_line_2') }}">
                        <input type="hidden" name="town_city" data-draft-mirror="town_city" value="{{ $field('town_city') }}">
                        <input type="hidden" name="county" data-draft-mirror="county" value="{{ $field('county') }}">
                        <input type="hidden" name="postcode" data-draft-mirror="postcode" value="{{ $field('postcode') }}">
                        <input type="hidden" name="mobile_number" data-draft-mirror="mobile_number" value="{{ $field('mobile_number') }}">
                        <input type="hidden" name="email" data-draft-mirror="email" value="{{ $field('email') }}">
                        <button type="submit" data-open-ticket-login>{{ __('tickets::public.sign_in_panel') }}</button>
                    </form>
                </div>
            @else
                <p class="muted">{{ __('tickets::public.intro_form') }}</p>
            @endif
            <x-mascot-tip />
        @endif
    </div>

    @if($mode === 'form')
        @if(count($services) === 0)
            <div class="panel">
                <p>{{ __('tickets::public.none') }}</p>
            </div>
        @elseif($showGuestSignUp && ! $registrationOpen)
            <div class="panel" data-registration-closed>
                <p>{{ __('tickets::public.registration_closed_body') }}</p>
                <div class="actions">
                    <a href="{{ route('public.login') }}" data-open-ticket-login>{{ __('tickets::public.sign_in_to_open') }}</a>
                </div>
            </div>
        @else
            <div class="panel" id="create" data-public-open-ticket-form>
                <h2>{{ __('tickets::public.form_heading') }}</h2>
                <form
                    method="post"
                    action="{{ route('tickets.public.store') }}"
                    enctype="multipart/form-data"
                    data-ticket-create-form
                    data-open-ticket-combined
                    @if($showGuestSignUp) data-guest-open-ticket @endif
                >
                    @csrf
                    <x-bot-protection form="ticket" />

                    @if($showGuestSignUp)
                        <fieldset data-guest-profile-fields>
                            <legend>{{ __('tickets::public.profile_heading') }}</legend>
                            <p class="ticket-register-note" role="note" data-register-note>
                                <strong>{{ __('tickets::public.register_note_heading') }}</strong>
                                {{ __('tickets::public.register_note_body') }}
                            </p>
                            <div class="row">
                                <div>
                                    <label for="first_name">{{ __('tickets::public.fields.first_name') }}</label>
                                    <input id="first_name" name="first_name" value="{{ $field('first_name') }}" autocomplete="given-name" required @error('first_name') aria-invalid="true" @enderror>
                                    @error('first_name')<p class="error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="last_name">{{ __('tickets::public.fields.last_name') }}</label>
                                    <input id="last_name" name="last_name" value="{{ $field('last_name') }}" autocomplete="family-name" required @error('last_name') aria-invalid="true" @enderror>
                                    @error('last_name')<p class="error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <label for="date_of_birth">{{ __('tickets::public.fields.date_of_birth') }}</label>
                            <input id="date_of_birth" aria-describedby="date_of_birth_hint" name="date_of_birth" value="{{ $field('date_of_birth') }}" placeholder="{{ __('tickets::public.fields.date_of_birth_placeholder') }}" inputmode="numeric" autocomplete="bday" required @error('date_of_birth') aria-invalid="true" @enderror>
                            <p class="muted" id="date_of_birth_hint">{{ __('tickets::public.fields.date_of_birth_hint') }}</p>
                            @error('date_of_birth')<p class="error">{{ $message }}</p>@enderror

                            <label for="email">{{ __('tickets::public.fields.email') }}</label>
                            <input id="email" type="email" name="email" value="{{ $field('email') }}" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
                            @error('email')<p class="error">{{ $message }}</p>@enderror

                            <label for="mobile_number">{{ __('tickets::public.fields.mobile_number') }}</label>
                            <input id="mobile_number" aria-describedby="mobile_hint" name="mobile_number" value="{{ $field('mobile_number') }}" autocomplete="tel" placeholder="+447..." required @error('mobile_number') aria-invalid="true" @enderror>
                            <p class="muted" id="mobile_hint">{{ __('tickets::public.fields.mobile_hint') }}</p>
                            @error('mobile_number')<p class="error">{{ $message }}</p>@enderror

                            <label for="address_line_1">{{ __('tickets::public.fields.address_line_1') }}</label>
                            <input id="address_line_1" name="address_line_1" value="{{ $field('address_line_1') }}" autocomplete="address-line1" required @error('address_line_1') aria-invalid="true" @enderror>
                            @error('address_line_1')<p class="error">{{ $message }}</p>@enderror

                            <label for="address_line_2">{{ __('tickets::public.fields.address_line_2') }}</label>
                            <input id="address_line_2" name="address_line_2" value="{{ $field('address_line_2') }}" autocomplete="address-line2">

                            <div class="row">
                                <div>
                                    <label for="town_city">{{ __('tickets::public.fields.town_city') }}</label>
                                    <input id="town_city" name="town_city" value="{{ $field('town_city') }}" autocomplete="address-level2" required @error('town_city') aria-invalid="true" @enderror>
                                    @error('town_city')<p class="error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="postcode">{{ __('tickets::public.fields.postcode') }}</label>
                                    <input id="postcode" name="postcode" value="{{ $field('postcode') }}" autocomplete="postal-code" required @error('postcode') aria-invalid="true" @enderror>
                                    @error('postcode')<p class="error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <label for="county">{{ __('tickets::public.fields.county') }}</label>
                            <input id="county" name="county" value="{{ $field('county') }}" autocomplete="address-level1">
                        </fieldset>
                    @endif

                    @if($showGuestSignUp)
                        <h3 data-guest-ticket-fields>{{ __('tickets::public.ticket_heading') }}</h3>
                    @endif
                    <div class="row">
                        <div>
                            <label for="service">{{ __('tickets::public.service_label') }}</label>
                            <select id="service" name="service" required data-open-ticket-service>
                                <option value="">{{ __('tickets::public.select_service') }}</option>
                                @foreach($services as $service)
                                    <option value="{{ $service['key'] }}" @selected($field('service', $prefillService) === $service['key'])>
                                        {{ $service['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="service_area">{{ __('tickets::ui.index.blade.service_area') }}</label>
                            <select id="service_area" name="service_area" required data-open-ticket-area data-category-parent>
                                <option value="">{{ __('tickets::public.select_area') }}</option>
                            </select>
                        </div>
                        <div data-cic-fields hidden>
                            <label for="sub_category">{{ __('tickets::ui.index.blade.subcategory') }}</label>
                            <select id="sub_category" name="sub_category" data-category-child>
                                <option value="">{{ __('tickets::ui.index.blade.select_subcategory') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="priority">{{ __('tickets::ui.index.blade.priority') }}</label>
                            <select id="priority" name="priority">
                                @foreach($priorities as $priority)
                                    <option value="{{ $priority }}" @selected($field('priority', 'medium') === $priority)>
                                        {{ \App\Support\WorkflowLabels::priority($priority) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div data-website-field hidden>
                        <label for="affected_website_key">
                            {{ __('tickets::ui.index.blade.affected_website') }}
                            <span class="required-mark" data-required-mark>{{ __('tickets::ui.index.blade.required') }}</span>
                        </label>
                        <select id="affected_website_key" name="affected_website_key">
                            <option value="">{{ __('tickets::ui.index.blade.select_website') }}</option>
                            @foreach($cicWebsites as $website)
                                <option value="{{ $website['key'] }}" @selected($field('affected_website_key') === $website['key'])>
                                    {{ $website['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div @if(!empty($kbSubjectSuggestionsUrl)) data-kb-subject-suggest data-kb-suggest-url="{{ $kbSubjectSuggestionsUrl }}" @endif>
                        <label for="subject">{{ __('tickets::ui.index.blade.subject') }}</label>
                        <input id="subject" name="subject" value="{{ $field('subject') }}" required>
                        <ul data-kb-subject-results hidden></ul>
                    </div>
                    <label for="description">{{ __('tickets::ui.index.blade.description') }}</label>
                    <x-rich-text-editor name="description" :value="$field('description')" required />
                    @unless($showGuestSignUp)
                        <div data-attachment-fields>
                            <x-attachment-uploads id-prefix="ticket-create" />
                        </div>
                    @endunless

                    @if($showGuestSignUp)
                        <fieldset>
                            <legend>{{ __('tickets::public.consent_legend') }}</legend>
                            <label class="inline-check legal-consent" for="registration_consent">
                                <input
                                    id="registration_consent"
                                    type="checkbox"
                                    name="registration_consent"
                                    value="1"
                                    @checked((bool) $field('registration_consent'))
                                    required
                                    @error('registration_consent') aria-invalid="true" @enderror
                                >
                                <span>
                                    {{ __('tickets::public.consent_prefix') }}
                                    <a href="{{ route('terms') }}">{{ __('tickets::public.terms_of_use') }}</a>
                                    {{ __('tickets::public.consent_and') }}
                                    <a
                                        href="{{ $privacyNoticeUrl }}"
                                        @if ($privacyOpensExternally) target="_blank" rel="noopener noreferrer" @endif
                                    >{{ __('tickets::public.privacy_notice') }}</a>{{ __('tickets::public.consent_account') }}
                                </span>
                            </label>
                            @error('registration_consent')<p class="error">{{ $message }}</p>@enderror
                        </fieldset>
                    @endif

                    <button type="submit">{{ $showGuestSignUp ? __('tickets::public.guest_submit') : __('tickets::ui.index.blade.create_ticket') }}</button>
                </form>
            </div>

            @include('tickets::public.combined-form-script', [
                'services' => $services,
                'cicGroups' => $cicGroups,
                'prefillService' => $field('service', $prefillService),
                'prefillArea' => $field('service_area', $prefillArea),
                'oldSubCategory' => $field('sub_category'),
            ])

            @if($showGuestSignUp)
                <script>
                    (function () {
                        var form = document.querySelector('[data-open-ticket-combined]');
                        var draft = document.querySelector('[data-guest-sign-in-draft]');
                        if (!form || !draft) return;
                        function sync() {
                            draft.querySelectorAll('[data-draft-mirror]').forEach(function (hidden) {
                                var name = hidden.getAttribute('data-draft-mirror');
                                var source = form.elements.namedItem(name);
                                if (!source) return;
                                if (source instanceof RadioNodeList) {
                                    hidden.value = source.value || '';
                                    return;
                                }
                                hidden.value = source.value || '';
                            });
                        }
                        form.addEventListener('input', sync);
                        form.addEventListener('change', sync);
                        sync();
                    })();
                </script>
            @endif
        @endif
    @endif
@endsection

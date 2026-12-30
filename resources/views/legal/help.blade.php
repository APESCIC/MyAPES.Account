@extends('layouts.app')

@section('title', __('seo.help.title'))
@section('meta_description', __('seo.help.description'))
@section('meta_keywords', __('seo.help.keywords'))

@section('content')
    <article class="panel legal-page" data-legal-page="help">
        <p class="eyebrow">{{ __('public.legal.help.blade.public_guide') }}</p>
        <h1>{{ __('public.chrome.app.blade.help') }}</h1>
        <p class="muted">{{ __('public.legal.help.blade.short_answers_for_public_accounts_staff_sign_in_and_how') }}</p>
        @if (Route::has('help-centre.index'))
            <p><a href="{{ route('help-centre.index') }}">{{ __('knowledge_base::ui.public.help_link') }}</a></p>
        @endif
        @if (!empty($kbHelpSearchSuggestionsUrl))
            <form method="get" action="{{ route('help-centre.search') }}" class="panel" data-help-kb-search data-kb-suggest-url="{{ $kbHelpSearchSuggestionsUrl }}">
                <label for="help-kb-search">{{ __('knowledge_base::ui.public.search_label') }}</label>
                <input id="help-kb-search" name="q" type="search" autocomplete="off">
                <button type="submit">{{ __('knowledge_base::ui.public.search') }}</button>
                <ul data-kb-subject-results hidden></ul>
            </form>
        @endif
        <x-mascot-tip />
        @include('legal._nav')
        @if($showStaffGuideLink ?? false)
            <p data-help-staff-link>{{ __('help.public_guide.staff_link_intro') }} <a href="{{ route('help.staff') }}">{{ __('help.public_guide.staff_link') }}</a>.</p>
        @endif
        @auth
            <p data-tour-restart>{{ __('tour.restart_intro') }} <a href="{{ route('dashboard', [\App\Support\Tour\GuidedTour::RESTART_QUERY => 1]) }}">{{ __('tour.restart') }}</a>.</p>
        @endauth

        <section>
            <h2>{{ __('public.legal.help.blade.which_sign_in_should_i_use') }}</h2>
            <p><a href="{{ route('public.login') }}">{{ __('public.chrome.app.blade.public_login') }}</a> is for clients who created a MyAPES account. Use your username or email and the password you chose at register.</p>
            <p>{{ __('public.legal.help.blade.staff_login_footer_only') }}</p>
        </section>

        <section>
            <h2>{{ __('public.legal.help.blade.create_or_recover_a_public_account') }}</h2>
            @registrationOpen
                <p>Use <a href="{{ route('public.register') }}">{{ __('public.chrome.app.blade.register') }}</a> to create a public account, then open the verification link we send to your email before you finish profile setup.</p>
            @else
                <p>{{ __('auth.common.registration_closed_help') }}</p>
            @endregistrationOpen
            <p>{{ __('public.legal.help.blade.if_you_cannot_sign_in_public_login_has_a_forgot_passwor') }}</p>
        </section>

        <section>
            <h2>{{ __('public.legal.help.blade.once_you_are_signed_in') }}</h2>
            <ul>
                <li>{{ __('public.legal.help.blade.dashboard_shows_work_that_needs_you_then_the_services_y') }}</li>
                <li>{{ __('public.legal.help.blade.profile_holds_your_contact_details_and_which_myapes_ser') }}</li>
                <li>{{ __('public.legal.help.blade.apes_cic_is_for_organisational_support_tickets_and_form') }}</li>
                <li>{{ __('public.legal.help.blade.apes_shelter_and_rescue_holds_pet_profiles_and_rescue_c') }}</li>
                <li>{{ __('public.legal.help.blade.apes_pet_care_clinic_holds_clinic_pet_records_tickets_a') }}</li>
            </ul>
        </section>

        <section id="account-settings">
            <h2>{{ __('help.account_settings.heading') }}</h2>
            <p>{{ __('help.account_settings.intro') }}</p>
            <p class="muted">{{ __('help.account_settings.screenshots') }}</p>
            <ul>
                <li>{{ __('help.account_settings.account') }}</li>
                <li>{{ __('help.account_settings.profile') }}</li>
                <li>{{ __('help.account_settings.security') }}</li>
                <li>{{ __('help.account_settings.requests') }}</li>
                <li>{{ __('help.account_settings.consents') }}</li>
                <li>{{ __('help.account_settings.download') }}</li>
                <li>{{ __('help.account_settings.privacy') }}</li>
            </ul>
            <p>{{ __('help.account_settings.legacy') }}</p>
        </section>

        <section id="open-a-ticket">
            <h2>{{ __('public.legal.help.blade.open_a_ticket') }}</h2>
            <p>{{ __('public.legal.help.blade.open_a_ticket_intro') }}</p>
            <p><a href="{{ route('tickets.public.index') }}">{{ __('public.legal.help.blade.open_a_ticket_link') }}</a> {{ __('public.legal.help.blade.open_a_ticket_steps') }}</p>
            <p>{{ __('public.legal.help.blade.open_a_ticket_staff') }}</p>
        </section>

        <section id="embed-ticket">
            <h2>{{ __('public.legal.help.blade.embed_ticket') }}</h2>
            <p>{{ __('public.legal.help.blade.embed_ticket_intro') }}</p>
            <p>{{ __('public.legal.help.blade.embed_ticket_editors') }}</p>
            <ol>
                <li>{{ __('public.legal.help.blade.embed_ticket_paste') }}</li>
                <li>{{ __('public.legal.help.blade.embed_ticket_preview') }}</li>
                <li>{{ __('public.legal.help.blade.embed_ticket_website') }}</li>
            </ol>
        </section>

        <section id="live-chat">
            <h2>{{ __('public.legal.help.blade.live_chat') }}</h2>
            <p>{{ __('public.legal.help.blade.live_chat_body') }}</p>
        </section>

        <section id="bookings">
            <h2>{{ __('public.legal.help.blade.bookings') }}</h2>
            <p>{{ __('public.legal.help.blade.bookings_body') }}</p>
        </section>

        <section>
            <h2>{{ __('public.legal.help.blade.ask_apes_cic_for_help') }}</h2>
            <p>Signed-in public accounts should open a ticket in the service they need. Use an APES CIC case when the matter is a privacy request, complaint, or other formal casework.</p>
            <p>{{ __('public.legal.help.blade.if_something_in_the_software_looks_broken_the_app_suppo') }}</p>
        </section>

        <section>
            <h2>{{ __('public.legal.help.blade.privacy_and_data_requests') }}</h2>
            <p>{{ __('public.legal.help.blade.if_you_already_have_a_public_account_sign_in_and_open_a') }}</p>
            @registrationOpen
                <p>If you cannot sign in, <a href="{{ route('public.register') }}">{{ __('public.legal.help.blade.create_a_public_account') }}</a> first, or contact APES CIC through the <a href="https://www.apes.org.uk" rel="noopener noreferrer">{{ __('public.legal.help.blade.apes_website') }}</a>.</p>
            @else
                <p>If you cannot sign in, contact APES CIC through the <a href="https://www.apes.org.uk" rel="noopener noreferrer">{{ __('public.legal.help.blade.apes_website') }}</a>.</p>
            @endregistrationOpen
        </section>

        <section id="appearance">
            <h2>{{ __('help.appearance.heading') }}</h2>
            <p>{{ __('help.appearance.intro') }}</p>
            <p>{{ __('help.appearance.persist_signed_in') }} {{ __('help.appearance.persist_guest') }}</p>
            <ul>
                <li>{{ __('help.appearance.user_menu') }}</li>
                <li>{{ __('help.appearance.profile') }}</li>
                <li>{{ __('help.appearance.guest_footer') }}</li>
            </ul>
            <p>{{ __('help.appearance.glassy') }} {{ __('help.appearance.jungle') }}</p>
            <p>{{ __('help.appearance.calm') }}</p>
        </section>

        <section id="staff-and-personal-accounts" data-help-staff-accounts>
            <h2>{{ __('public.legal.help.staff_accounts.heading') }}</h2>
            <p>{{ __('public.legal.help.staff_accounts.why') }}</p>
            <p>{{ __('public.legal.help.staff_accounts.conflict') }}</p>
            <p>{{ __('public.legal.help.staff_accounts.how') }}</p>
            <p>{{ __('public.legal.help.staff_accounts.archived') }}</p>
            @registrationOpen
                <p><a href="{{ route('public.register') }}">{{ __('public.account_separation.register') }}</a></p>
            @endregistrationOpen
        </section>

        <section>
            <h2>{{ __('public.legal.help.blade.notices') }}</h2>
            <p>Read the <a href="{{ route('privacy') }}">{{ __('public.legal.cookies.blade.privacy_notice') }}</a>, <a href="{{ route('cookies') }}">{{ __('public.legal.help.blade.cookie_notice') }}</a>, and <a href="{{ route('terms') }}">{{ __('public.legal.cookies.blade.terms_of_use') }}</a> for how the portal handles information and account use.</p>
        </section>
    </article>
@endsection

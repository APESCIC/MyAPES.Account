@extends('layouts.app')

@section('title', __('account.settings.tabs.consents').__('seo.default.title_suffix'))
@section('page_title', __('account.settings.tabs.consents'))
@section('page_subtitle', __('account.settings.consents_intro'))

@section('content')
    <div class="panel-stack">
        <section class="panel" aria-labelledby="account-consents-title">
            <h2 id="account-consents-title" class="visually-hidden">{{ __('account.settings.tabs.consents') }}</h2>
            <p class="muted">{{ __('account.settings.consents_intro') }}</p>
            @include('account._subnav')
        </section>

        <section class="panel" id="consents-confirmed">
            @if ($preference?->confirmed_at)
                <p>{{ __('account.settings.consents.confirmed', ['date' => $confirmedAt]) }}</p>
            @else
                <p>{{ __('account.settings.consents.not_confirmed') }}</p>
            @endif
        </section>

        @include('account._privacy-contact-preferences')
        @include('account._privacy-email-opt-in')

        <section class="panel" id="form-consents" aria-labelledby="form-consents-title">
            <h2 id="form-consents-title">{{ __('account.settings.consents.forms_heading') }}</h2>
            <p class="muted">{{ __('account.settings.consents.forms_intro') }}</p>
            @if ($formConsents === [])
                <p>{{ __('account.settings.consents.forms_empty') }}</p>
            @else
                <ul>
                    @foreach ($formConsents as $row)
                        <li>
                            <p>{{ $row['label'] }}</p>
                            <p class="muted">{{ __('account.settings.consents.recorded', ['date' => $row['recorded_at']]) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection

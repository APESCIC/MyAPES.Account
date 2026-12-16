@extends('layouts.app')

@section('title', __('account.settings.tabs.privacy').__('seo.default.title_suffix'))
@section('page_title', __('account.settings.tabs.privacy'))
@section('page_subtitle', __('account.settings.privacy_intro'))

@section('content')
    <div class="panel-stack">
        <section class="panel" aria-labelledby="account-privacy-title">
            <h2 id="account-privacy-title" class="visually-hidden">{{ __('account.settings.tabs.privacy') }}</h2>
            <p class="muted">{{ __('account.settings.privacy_intro') }}</p>
            @include('account._subnav')
        </section>

        <section class="panel" id="privacy-overview">
            <p class="muted">{{ __('account.settings.privacy.overview') }}</p>
            <p>
                <a href="{{ route('privacy') }}">{{ __('account.settings.privacy_notice_link') }}</a>
                ·
                <a href="{{ route('cookies') }}">{{ __('account.settings.cookies_notice_link') }}</a>
            </p>
        </section>

        <section class="panel" id="privacy-consents-link">
            <p>
                <a href="{{ route('account.consents') }}">{{ __('account.settings.tabs.consents') }}</a>
            </p>
        </section>

        @include('account._privacy-notifications')
        @include('account._privacy-cookies')

        <section class="panel" id="privacy-download-link">
            <p>
                <a href="{{ route('account.download') }}">{{ __('account.settings.tabs.download') }}</a>
            </p>
        </section>
    </div>
@endsection
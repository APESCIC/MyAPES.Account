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

        <section class="panel" id="consents-register">
            <p class="muted">{{ __('account.settings.consents_intro') }}</p>
        </section>
    </div>
@endsection

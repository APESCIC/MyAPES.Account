@extends('layouts.app')

@section('title', __('account.settings.tabs.requests').__('seo.default.title_suffix'))
@section('page_title', __('account.settings.tabs.requests'))
@section('page_subtitle', __('account.settings.requests_intro'))

@section('content')
    <div class="panel-stack">
        <section class="panel" aria-labelledby="account-requests-title">
            <h2 id="account-requests-title" class="visually-hidden">{{ __('account.settings.tabs.requests') }}</h2>
            <p class="muted">{{ __('account.settings.requests_intro') }}</p>
            @include('account._subnav')
        </section>

        <section class="panel" id="my-requests">
            <p class="muted">{{ __('account.settings.requests_intro') }}</p>
        </section>
    </div>
@endsection

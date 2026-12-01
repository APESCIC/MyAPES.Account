@extends('layouts.app')

@section('title', __('account.settings.tabs.account').__('seo.default.title_suffix'))
@section('page_title', __('account.settings.tabs.account'))
@section('page_subtitle', __('account.settings.account_intro'))

@section('content')
    <div class="panel-stack">
        <section class="panel" aria-labelledby="account-settings-title">
            {{-- Page title comes from the workspace page header (#1089); keep a single heading. --}}
            <h2 id="account-settings-title" class="visually-hidden">{{ __('account.settings.tabs.account') }}</h2>
            <p class="muted">{{ __('account.settings.account_intro') }}</p>
            @include('account._subnav')
        </section>

        @include('account._sign-in-methods')
        @if ($usesStaffDirectoryProfile ?? false)
            @include('account._account-staff-directory')
        @else
            @include('account._email')
            @include('account._username')
        @endif
        @include('profile._appearance')
    </div>
@endsection
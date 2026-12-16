@extends('layouts.app')

@section('title', __('account.settings.tabs.download').__('seo.default.title_suffix'))
@section('page_title', __('account.settings.tabs.download'))
@section('page_subtitle', __('account.settings.download_intro'))

@section('content')
    <div class="panel-stack">
        <section class="panel" aria-labelledby="account-download-title">
            <h2 id="account-download-title" class="visually-hidden">{{ __('account.settings.tabs.download') }}</h2>
            <p class="muted">{{ __('account.settings.download_intro') }}</p>
            @include('account._subnav')
        </section>

        <section class="panel" id="download-erasure">
            <p class="muted">{{ __('account.settings.download_intro') }}</p>
        </section>
    </div>
@endsection

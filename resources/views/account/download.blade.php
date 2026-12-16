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

        <section class="panel" id="download-status" aria-labelledby="download-status-title">
            <h2 id="download-status-title" class="visually-hidden">{{ __('account.settings.download_status.heading') }}</h2>
            @if ($downloadStatus['last_download'])
                <p>{{ __('account.settings.download_status.last_download', ['date' => $downloadStatus['last_download']]) }}</p>
            @else
                <p>{{ __('account.settings.download_status.never_downloaded') }}</p>
            @endif
            @if ($downloadStatus['open_request'])
                <p id="erasure-status">{{ __('account.settings.download_status.open_request', ['status' => $downloadStatus['open_request']['status'], 'date' => $downloadStatus['open_request']['opened_at']]) }}</p>
            @else
                <p id="erasure-status">{{ __('account.settings.download_status.no_open_request') }}</p>
            @endif
        </section>

        @include('account._privacy-data-export')
        @include('account._privacy-deletion')
    </div>
@endsection

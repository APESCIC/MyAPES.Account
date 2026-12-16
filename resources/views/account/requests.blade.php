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
            @if ($myRequests === [])
                <p>{{ __('account.settings.requests_list.empty') }}</p>
            @else
                <ul>
                    @foreach ($myRequests as $row)
                        <li>
                            <p>
                                @if ($row['url'])
                                    <a href="{{ $row['url'] }}">{{ $row['title'] }}</a>
                                @else
                                    {{ $row['title'] }}
                                @endif
                            </p>
                            <p class="muted">{{ $row['kind'] }} · {{ __('account.settings.requests_list.state') }}: {{ $row['status'] }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection

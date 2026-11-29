@extends('layouts.app')

@section('title', __('profile_matching.match_queue.title').' | '.__('workspace.app_name'))

@section('content')
    <div class="panel-stack">
        <div class="panel">
            <h1>{{ __('profile_matching.match_queue.title') }}</h1>
            <p class="muted">{{ __('profile_matching.match_queue.intro') }}</p>
            <p><a href="{{ route($backRoute) }}">{{ __('profile_matching.match_queue.back') }}</a></p>
        </div>

        @include('clients.partials.match-suggestions-table', [
            'approveRoute' => 'admin.public-profiles.match-suggestions.approve',
            'rejectRoute' => 'admin.public-profiles.match-suggestions.reject',
            'accountShowRoute' => 'admin.public-accounts.show',
            'accountShowParam' => 'user',
            'profileShowRoute' => 'admin.public-profiles.show',
            'profileShowParam' => 'user',
        ])
    </div>
@endsection
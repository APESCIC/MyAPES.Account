@extends('layouts.app')

@section('title', __('profile_matching.link.heading').' | '.__('workspace.app_name'))

@section('content')
    <div class="panel-stack">
        <div class="panel">
            <h1>{{ __('profile_matching.link.heading') }}</h1>
            <p><a href="{{ route($showRoute, [$showRouteParam => $anchor, 'tab' => 'account_management']) }}">{{ __('profile_matching.link.back_to_hub') }}</a></p>
        </div>

        @include('clients.partials.link-profile-form', [
            'linkRoute' => 'admin.public-profiles.link-profile',
        ])
    </div>
@endsection
@extends('layouts.app')

@section('title', __('tickets::embed.verified_heading').' | '.__('workspace.app_name'))

@section('content')
    <div class="panel" data-embed-verified>
        <h1>{{ __('tickets::embed.verified_heading') }}</h1>
        <p>{{ __('tickets::embed.verified_body', ['reference' => '#'.$ticket->id]) }}</p>
        @if ($ticket->user_id !== null)
            <p>{{ __('tickets::embed.verified_account') }}</p>
            <div class="actions">
                <a href="{{ route('public.login') }}" data-embed-verified-login>{{ __('tickets::embed.verified_login') }}</a>
            </div>
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', __('tickets::public.check_email.title').' | '.__('workspace.app_name'))

@section('content')
    <div class="panel" data-guest-open-ticket-check-email>
        <h1>{{ __('tickets::public.check_email.title') }}</h1>
        <p>{{ __('tickets::public.check_email.body') }}</p>
        <x-mascot-tip />
        <div class="actions">
            <a href="{{ route('public.login') }}">{{ __('tickets::public.check_email.sign_in') }}</a>
            <a href="{{ route('home') }}">{{ __('tickets::public.check_email.home') }}</a>
        </div>
    </div>
@endsection

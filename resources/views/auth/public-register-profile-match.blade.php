@extends('layouts.app')

@section('title', __('auth.register.profile_match.title'))
@section('meta_description', __('auth.register.profile_match.description'))
@section('meta_keywords', __('seo.register.keywords'))

@section('content')
    <div class="panel">
        <h1>{{ __('auth.register.profile_match.heading') }}</h1>
        <p class="muted">{{ __('auth.register.profile_match.intro') }}</p>
        @if (session('status'))
            <p class="status">{{ session('status') }}</p>
        @endif
        <x-mascot-tip />
        <form method="post" action="{{ route('public.register.profile-match.submit') }}">
            @csrf
            <label for="date_of_birth">{{ __('auth.register.date_of_birth') }}</label>
            <input id="date_of_birth" type="text" name="date_of_birth" value="{{ old('date_of_birth') }}" placeholder="{{ __('auth.register.date_of_birth_placeholder') }}" inputmode="numeric" autocomplete="bday" required>
            <p class="muted">{{ __('auth.register.date_of_birth_hint') }}</p>
            @error('date_of_birth')<p class="error">{{ $message }}</p>@enderror

            <label for="postcode">{{ __('auth.register.profile_match.postcode') }}</label>
            <input id="postcode" type="text" name="postcode" value="{{ old('postcode') }}" autocomplete="postal-code" required>
            @error('postcode')<p class="error">{{ $message }}</p>@enderror

            <label for="address_line_1">{{ __('auth.register.profile_match.address_line_1') }}</label>
            <input id="address_line_1" type="text" name="address_line_1" value="{{ old('address_line_1') }}" autocomplete="address-line1" required>
            @error('address_line_1')<p class="error">{{ $message }}</p>@enderror

            <div class="actions">
                <button type="submit">{{ __('auth.register.profile_match.submit') }}</button>
            </div>
        </form>
        <form method="post" action="{{ route('public.register.profile-match.skip') }}" class="actions">
            @csrf
            <button type="submit" class="link-button">{{ __('auth.register.profile_match.skip') }}</button>
        </form>
    </div>
@endsection
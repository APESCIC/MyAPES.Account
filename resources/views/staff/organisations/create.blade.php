@extends('layouts.app')

@section('title', __('staff.organisations.create_title'))

@section('content')
    <section class="panel stack-spaced" aria-labelledby="organisation-create-title">
        <h1 id="organisation-create-title">{{ __('staff.organisations.create') }}</h1>
        <p class="muted">{{ __('staff.organisations.create_intro') }}</p>

        <form method="post" action="{{ route('organisations.store') }}" class="stack-spaced">
            @csrf
            <div>
                <label for="name">{{ __('staff.organisations.name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="notes">{{ __('staff.organisations.notes') }}</label>
                <textarea id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes') }}</textarea>
                @error('notes') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button type="submit">{{ __('staff.organisations.save') }}</button>
        </form>
    </section>
@endsection

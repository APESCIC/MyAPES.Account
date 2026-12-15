@extends('layouts.app')

@section('title', $organisation->name.' | '.__('staff.organisations.heading'))

@section('content')
    <section class="panel stack-spaced" aria-labelledby="organisation-show-title" data-crm-organisation>
        <h1 id="organisation-show-title">{{ $organisation->name }}</h1>
        @if($organisation->notes)
            <p>{{ $organisation->notes }}</p>
        @endif

        <h2>{{ __('staff.organisations.people') }}</h2>
        @if($organisation->people->isEmpty())
            <p class="muted">{{ __('staff.organisations.no_people') }}</p>
        @else
            <ul>
                @foreach($organisation->people as $person)
                    <li>
                        <a href="{{ route('clients.show', $person) }}">{{ $person->name }}</a>
                        <span class="muted"> — {{ $person->pivot->relationship }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @can('staff.clients.manage')
            <form method="post" action="{{ route('organisations.people.store', $organisation) }}" class="stack-spaced">
                @csrf
                <h3>{{ __('staff.organisations.link_person') }}</h3>
                <div>
                    <label for="user_id">{{ __('staff.organisations.person_id') }}</label>
                    <input id="user_id" name="user_id" type="number" required min="1" value="{{ old('user_id') }}">
                    @error('user_id') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="relationship">{{ __('staff.organisations.relationship') }}</label>
                    <input id="relationship" name="relationship" type="text" value="{{ old('relationship', 'member') }}" maxlength="64">
                </div>
                <button type="submit">{{ __('staff.organisations.link') }}</button>
            </form>
        @endcan

        <p><a href="{{ route('organisations.index') }}">{{ __('staff.organisations.back') }}</a></p>
    </section>
@endsection

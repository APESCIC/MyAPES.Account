@extends('layouts.app')

@section('title', __('staff.organisations.index_title'))

@section('content')
    <section class="panel stack-spaced" aria-labelledby="organisations-title">
        <header class="stack-spaced">
            <h1 id="organisations-title">{{ __('staff.organisations.heading') }}</h1>
            <p class="muted">{{ __('staff.organisations.intro') }}</p>
            @can('staff.clients.create')
                <p>
                    <a href="{{ route('organisations.create') }}" class="button">{{ __('staff.organisations.create') }}</a>
                </p>
            @endcan
        </header>

        @if($organisations->total() === 0)
            <p class="muted">{{ __('staff.organisations.empty') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('staff.organisations.name') }}</th>
                        <th scope="col">{{ __('staff.organisations.people_count') }}</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($organisations as $organisation)
                        <tr>
                            <td>{{ $organisation->name }}</td>
                            <td>{{ $organisation->people_count }}</td>
                            <td>
                                <a href="{{ route('organisations.show', $organisation) }}">{{ __('staff.organisations.open') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $organisations->links() }}
        @endif
    </section>
@endsection

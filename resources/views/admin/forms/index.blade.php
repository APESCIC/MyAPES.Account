@extends('layouts.app')

@section('title', __('admin.forms.page_title'))

@section('content')
    <div data-forms-hub>
    <header class="page-heading forms-hub-heading">
        <div>
            <p class="eyebrow">{{ __('admin.forms.eyebrow') }}</p>
            <h1>{{ __('admin.forms.heading') }}</h1>
            <p>{{ __('admin.forms.intro') }}</p>
        </div>
        @if ($canCreateForm ?? false)
            <p class="actions">
                <a class="button" href="{{ route('admin.forms.create') }}">{{ __('admin.forms.new_form') }}</a>
            </p>
        @endif
    </header>

    <nav class="forms-type-chips" aria-label="{{ __('admin.forms.filters.type_chips') }}" data-forms-type-chips>
        @php
            $chipQuery = array_filter([
                'q' => $filters['q'] !== '' ? $filters['q'] : null,
                'module' => $filters['module'] !== '' ? $filters['module'] : null,
                'status' => $filters['status'] !== '' ? $filters['status'] : null,
            ], static fn ($value) => $value !== null);
        @endphp
        <a href="{{ route('admin.forms.index', $chipQuery) }}" @if ($filters['type'] === '') aria-current="page" @endif>{{ __('admin.forms.filters.all_types') }}</a>
        @foreach ($types as $type)
            <a href="{{ route('admin.forms.index', array_merge($chipQuery, ['type' => $type])) }}" @if ($filters['type'] === $type) aria-current="page" @endif>{{ __("admin.forms.types.{$type}") }}</a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('admin.forms.index') }}" class="panel forms-filters" data-forms-filters>
        @if ($filters['type'] !== '')
            <input type="hidden" name="type" value="{{ $filters['type'] }}">
        @endif

        <label for="forms-q">{{ __('admin.forms.filters.search') }}</label>
        <input id="forms-q" name="q" type="search" value="{{ $filters['q'] }}">

        <label for="forms-module">{{ __('admin.forms.filters.module') }}</label>
        <select id="forms-module" name="module">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            @foreach ($modules as $module)
                <option value="{{ $module }}" @selected($filters['module'] === $module)>{{ $module === 'core' ? __('admin.forms.owner_core') : $module }}</option>
            @endforeach
        </select>

        <label for="forms-status">{{ __('admin.forms.filters.status') }}</label>
        <select id="forms-status" name="status">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __("admin.forms.statuses.{$status}") }}</option>
            @endforeach
        </select>

        <div class="actions">
            <button type="submit">{{ __('admin.access.apply_filters') }}</button>
            <a class="button-link" href="{{ route('admin.forms.index') }}">{{ __('admin.access.clear_filters') }}</a>
        </div>
    </form>

    @include('admin.forms.partials.create-volunteer-form')

    <section class="panel" aria-labelledby="forms-results-heading">
        <h2 id="forms-results-heading">{{ __('admin.forms.results') }}</h2>
        @include('admin.forms.partials.table', ['forms' => $forms, 'showOwner' => true])
    </section>
    </div>
@endsection

@extends('layouts.app')

@section('title', __('admin.forms.page_title'))

@section('content')
    <div data-forms-hub>
    <header class="page-heading">
        <div>
            <p class="eyebrow">{{ __('admin.forms.eyebrow') }}</p>
            <h1>{{ __('admin.forms.heading') }}</h1>
            <p>{{ __('admin.forms.intro') }}</p>
        </div>
    </header>

    <form method="get" action="{{ route('admin.forms.index') }}" class="stacked-form panel" data-forms-filters>
        <label for="forms-q">{{ __('admin.forms.filters.search') }}</label>
        <input id="forms-q" name="q" type="search" value="{{ $filters['q'] }}">

        <label for="forms-type">{{ __('admin.forms.filters.type') }}</label>
        <select id="forms-type" name="type">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected($filters['type'] === $type)>{{ __("admin.forms.types.{$type}") }}</option>
            @endforeach
        </select>

        <label for="forms-module">{{ __('admin.forms.filters.module') }}</label>
        <select id="forms-module" name="module">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            @foreach ($modules as $module)
                <option value="{{ $module }}" @selected($filters['module'] === $module)>{{ $module }}</option>
            @endforeach
        </select>

        <label for="forms-status">{{ __('admin.forms.filters.status') }}</label>
        <select id="forms-status" name="status">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __("admin.forms.statuses.{$status}") }}</option>
            @endforeach
        </select>

        <label for="forms-embedding">{{ __('admin.forms.filters.embedding') }}</label>
        <select id="forms-embedding" name="embedding">
            <option value="">{{ __('admin.forms.filters.any') }}</option>
            <option value="yes" @selected($filters['embedding'] === 'yes')>{{ __('admin.forms.embedding.yes') }}</option>
            <option value="no" @selected($filters['embedding'] === 'no')>{{ __('admin.forms.embedding.no') }}</option>
            <option value="external" @selected($filters['embedding'] === 'external')>{{ __('admin.forms.embedding.external') }}</option>
        </select>

        <div class="actions">
            <button type="submit">{{ __('admin.access.apply_filters') }}</button>
            <a class="button-link" href="{{ route('admin.forms.index') }}">{{ __('admin.access.clear_filters') }}</a>
        </div>
    </form>

    <section class="panel" aria-labelledby="forms-results-heading">
        <h2 id="forms-results-heading">{{ __('admin.forms.results') }}</h2>
        @if ($forms->isEmpty())
            <p class="muted">{{ __('admin.forms.empty') }}</p>
        @else
            <table class="data-table" data-forms-table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.forms.columns.form') }}</th>
                        <th scope="col">{{ __('admin.forms.columns.type') }}</th>
                        <th scope="col">{{ __('admin.forms.columns.owner') }}</th>
                        <th scope="col">{{ __('admin.forms.columns.status') }}</th>
                        <th scope="col">{{ __('admin.forms.columns.embedding') }}</th>
                        <th scope="col">{{ __('admin.forms.columns.submissions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($forms as $form)
                        @php
                            $owner = $form->ownerModule ?? $form->ownerPlugin ?? __('admin.forms.owner_core');
                            $count = $form->submissionsInLast30Days();
                            $embeddingLabel = $form->external
                                ? __('admin.forms.embedding.external')
                                : ($form->embeddable ? __('admin.forms.embedding.yes') : __('admin.forms.embedding.no'));
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.forms.show', $form->key) }}">{{ $form->name }}</a>
                                @if ($form->publicUrl)
                                    <div class="muted"><a href="{{ $form->publicUrl }}" target="_blank" rel="noopener">{{ $form->publicUrl }}</a></div>
                                @endif
                            </td>
                            <td>{{ __("admin.forms.types.{$form->type}") }}</td>
                            <td>{{ $owner }}</td>
                            <td>{{ __("admin.forms.statuses.{$form->status}") }}</td>
                            <td>{{ $embeddingLabel }}</td>
                            <td>
                                @if ($form->external)
                                    —
                                @elseif ($form->submissionsUrl !== null && $count !== null)
                                    <a href="{{ $form->submissionsUrl }}">{{ $count }}</a>
                                @elseif ($count !== null)
                                    {{ $count }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
    </div>
@endsection

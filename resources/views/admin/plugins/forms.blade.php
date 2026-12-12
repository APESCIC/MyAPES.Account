@extends('layouts.app')

@php
    $pluginDef = $plugin['definition'];
@endphp

@section('title', __('admin.plugins.forms_page_title', ['plugin' => $pluginDef->name]))

@section('content')
    <div data-forms-hub>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('admin.plugins.forms_eyebrow', ['plugin' => $pluginDef->name]) }}</p>
                <h1>{{ __('admin.plugins.forms_heading') }}</h1>
                <p>{{ __('admin.plugins.forms_intro', ['plugin' => $pluginDef->name]) }}</p>
            </div>
            <p class="actions">
                <a href="{{ route('admin.plugins.show', $pluginDef->key) }}">{{ __('admin.plugins.back_to_plugin', ['plugin' => $pluginDef->name]) }}</a>
                {{ __('admin.plugins.action_separator') }}
                <a href="{{ route('admin.forms.index') }}">{{ __('admin.plugins.open_all_forms') }}</a>
            </p>
        </header>

        @include('admin.forms.partials.create-volunteer-form')

        <section class="panel" aria-labelledby="plugin-forms-heading">
            <h2 id="plugin-forms-heading">{{ __('admin.forms.results') }}</h2>
            @include('admin.forms.partials.table', ['forms' => $forms, 'showOwner' => false])
        </section>
    </div>
@endsection

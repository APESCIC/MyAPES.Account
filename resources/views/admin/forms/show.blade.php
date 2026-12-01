@extends('layouts.app')

@section('title', $form->name)

@section('content')
    <div data-forms-hub>
    <header class="page-heading">
        <div>
            <p class="eyebrow">{{ __('admin.forms.eyebrow') }}</p>
            <h1>{{ $form->name }}</h1>
            <p>{{ __('admin.forms.show.intro') }}</p>
        </div>
        <div class="actions">
            <a class="button-link" href="{{ route('admin.forms.index') }}">{{ __('admin.forms.back_to_list') }}</a>
        </div>
    </header>

    @if (count($tabs) > 1)
        @include('admin.forms._tabs', ['form' => $form, 'tab' => $tab, 'tabs' => $tabs])
    @endif

    @switch($tab)
        @case('overview')
            @include('admin.forms.tabs.overview')
            @break
        @case('fields')
            @include('admin.forms.tabs.fields', ['recruitmentRoles' => $recruitmentRoles ?? collect()])
            @break
        @case('spam')
            @include('admin.forms.tabs.spam')
            @break
        @case('privacy')
            @include('admin.forms.tabs.privacy')
            @break
        @case('submissions')
            @include('admin.forms.tabs.submissions')
            @break
        @case('history')
            @include('admin.forms.tabs.history', ['historyEntries' => $historyEntries ?? collect()])
            @break
        @case('embedding')
            @include('admin.forms.tabs.embedding')
            @break
    @endswitch
    </div>
@endsection
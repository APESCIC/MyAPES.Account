@extends('layouts.app')

@section('title', __('admin.forms.create.page_title'))

@section('content')
    <div data-forms-hub>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('admin.forms.eyebrow') }}</p>
                <h1>{{ __('admin.forms.create.heading') }}</h1>
                <p>{{ __('admin.forms.create.intro') }}</p>
            </div>
            <p class="actions">
                <a class="button-link" href="{{ route('admin.forms.index') }}">{{ __('admin.forms.back_to_list') }}</a>
            </p>
        </header>
        <section class="panel">
            <p>{{ __('admin.forms.create.stub') }}</p>
        </section>
    </div>
@endsection

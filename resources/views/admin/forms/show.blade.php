@extends('layouts.app')

@section('title', $form->name)

@section('content')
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

    <section class="panel" aria-labelledby="form-overview-heading">
        <h2 id="form-overview-heading">{{ __('admin.forms.tabs.overview') }}</h2>
        <dl class="definition-list">
            <div>
                <dt>{{ __('admin.forms.columns.type') }}</dt>
                <dd>{{ __('admin.forms.types.'.$form->type) }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.forms.columns.owner') }}</dt>
                <dd>{{ $form->ownerModule ?? $form->ownerPlugin ?? __('admin.forms.owner_core') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.forms.columns.status') }}</dt>
                <dd>{{ __('admin.forms.statuses.'.$form->status) }}</dd>
            </div>
            @if ($form->publicUrl)
                <div>
                    <dt>{{ __('admin.forms.show.public_url') }}</dt>
                    <dd><a href="{{ $form->publicUrl }}" target="_blank" rel="noopener">{{ $form->publicUrl }}</a></dd>
                </div>
            @endif
        </dl>
        @if ($form->external)
            <p class="muted">{{ __('admin.forms.show.external_only') }}</p>
        @endif
    </section>
@endsection

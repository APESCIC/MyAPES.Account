@extends('layouts.app')

@section('title', __('admin.forms.create.page_title'))

@section('content')
    <div data-forms-hub>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('admin.forms.eyebrow') }}</p>
                <h1>{{ __('admin.forms.create.heading') }}</h1>
                <p>{{ __('admin.forms.create.intro') }}</p>
                <p class="muted">{{ __('admin.forms.create.step', ['current' => $step]) }}</p>
            </div>
            <p class="actions">
                <a class="button-link" href="{{ route('admin.forms.index') }}">{{ __('admin.forms.back_to_list') }}</a>
            </p>
        </header>

        @if ($step === 1)
            <form method="post" action="{{ route('admin.forms.create.type') }}" class="panel stacked-form">
                @csrf
                <fieldset class="forms-wizard-cards">
                    <legend>{{ __('admin.forms.create.step_type') }}</legend>
                    <p class="muted">{{ __('admin.forms.create.type_help') }}</p>
                    @foreach ($types as $choice)
                        <label class="forms-wizard-card">
                            <input type="radio" name="type" value="{{ $choice }}" @checked(old('type', $type) === $choice) required>
                            <span>{{ __("admin.forms.types.{$choice}") }}</span>
                        </label>
                    @endforeach
                    @error('type')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror
                </fieldset>
                <p class="muted">{{ __('admin.forms.create.system_help') }}</p>
                <div class="actions">
                    <button type="submit">{{ __('admin.forms.create.continue') }}</button>
                </div>
            </form>
        @elseif ($step === 2)
            <form method="post" action="{{ route('admin.forms.create.start') }}" class="panel stacked-form">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <fieldset class="forms-wizard-cards">
                    <legend>{{ __('admin.forms.create.step_start') }}</legend>
                    <p class="muted">{{ __('admin.forms.create.start_help') }}</p>
                    <label class="forms-wizard-card">
                        <input type="radio" name="start" value="default" @checked(old('start', $start) === 'default') required>
                        <span>{{ __('admin.forms.create.start_default') }}</span>
                    </label>
                    <label class="forms-wizard-card">
                        <input type="radio" name="start" value="copy" @checked(old('start', $start) === 'copy')>
                        <span>{{ __('admin.forms.create.start_copy') }}</span>
                    </label>
                    <label class="forms-wizard-card">
                        <input type="radio" name="start" value="blank" @checked(old('start', $start) === 'blank')>
                        <span>{{ __('admin.forms.create.start_blank') }}</span>
                    </label>
                    @error('start')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror
                </fieldset>

                <label for="wizard-source">{{ __('admin.forms.create.source') }}</label>
                <select id="wizard-source" name="source" @error('source') aria-invalid="true" @enderror>
                    <option value="">{{ __('admin.forms.create.source_placeholder') }}</option>
                    @foreach ($sources as $form)
                        <option value="{{ $form->key }}" @selected(old('source', $source) === $form->key)>{{ $form->name }}</option>
                    @endforeach
                </select>
                @error('source')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror

                <div class="actions">
                    <a class="button-link" href="{{ route('admin.forms.create') }}">{{ __('admin.forms.create.back') }}</a>
                    <button type="submit">{{ __('admin.forms.create.continue') }}</button>
                </div>
            </form>
        @else
            <form method="post" action="{{ route('admin.forms.create.store') }}" class="panel stacked-form">
                @csrf
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="start" value="{{ $start }}">
                <input type="hidden" name="source" value="{{ $source }}">

                <h2>{{ __('admin.forms.create.step_details') }}</h2>

                <label for="wizard-name">{{ __('admin.forms.create.name') }}</label>
                <input id="wizard-name" name="name" value="{{ old('name') }}" required maxlength="120" @error('name') aria-invalid="true" aria-describedby="wizard-name-error" @enderror>
                @error('name')
                    <p id="wizard-name-error" class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror

                @if ($type === 'ticket')
                    <fieldset>
                        <legend>{{ __('admin.forms.create.services') }}</legend>
                        <p class="muted">{{ __('admin.forms.create.service_help') }}</p>
                        @foreach ($ticketServices as $key => $label)
                            <label>
                                <input type="checkbox" name="enabled_services[]" value="{{ $key }}" @checked(in_array($key, old('enabled_services', array_keys($ticketServices)), true))>
                                {{ $label }}
                            </label>
                        @endforeach
                        @error('enabled_services')
                            <p class="alert alert-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @elseif ($type === 'recruitment')
                    <label for="wizard-role">{{ __('admin.forms.create.role') }}</label>
                    <select id="wizard-role" name="recruitment_role_id">
                        <option value="">{{ __('admin.forms.create.role_placeholder') }}</option>
                        @foreach ($volunteerRoles as $role)
                            <option value="{{ $role->id }}" @selected((string) old('recruitment_role_id') === (string) $role->id)>{{ $role->title }}</option>
                        @endforeach
                    </select>
                    @error('recruitment_role_id')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror
                @else
                    <label for="wizard-service">{{ __('admin.forms.create.service') }}</label>
                    <input id="wizard-service" name="service" value="{{ old('service') }}" maxlength="120">
                    @error('service')
                        <p class="alert alert-danger" role="alert">{{ $message }}</p>
                    @enderror
                @endif

                <label for="wizard-confirmation">{{ __('admin.forms.create.confirmation') }}</label>
                <textarea id="wizard-confirmation" name="confirmation_text" maxlength="2000" rows="4">{{ old('confirmation_text') }}</textarea>
                <p class="muted">{{ __('admin.forms.create.confirmation_help') }}</p>
                @error('confirmation_text')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror

                <section aria-labelledby="wizard-review-heading">
                    <h2 id="wizard-review-heading">{{ __('admin.forms.create.review') }}</h2>
                    <dl class="definition-list">
                        <div>
                            <dt>{{ __('admin.forms.create.review_type') }}</dt>
                            <dd>{{ __("admin.forms.types.{$type}") }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('admin.forms.create.review_start') }}</dt>
                            <dd>{{ match ($start) {
                                'default' => __('admin.forms.create.start_default'),
                                'copy' => __('admin.forms.create.start_copy'),
                                default => __('admin.forms.create.start_blank'),
                            } }}</dd>
                        </div>
                    </dl>
                    <p>{{ __('admin.forms.create.review_status') }}</p>
                </section>

                <div class="actions">
                    <a class="button-link" href="{{ route('admin.forms.create', ['step' => 2, 'type' => $type]) }}">{{ __('admin.forms.create.back') }}</a>
                    <button type="submit">{{ __('admin.forms.create.submit') }}</button>
                </div>
            </form>
        @endif
    </div>
@endsection

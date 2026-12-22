@php
    $customRecord = $customRecord ?? null;
@endphp
@if ($customRecord)
    <section class="panel" aria-labelledby="custom-builder-heading">
        <h2 id="custom-builder-heading">{{ __('admin.forms.custom.builder') }}</h2>
        <p class="muted">{{ __('admin.forms.custom.builder_help') }}</p>

        @foreach ($customRecord->fields as $field)
            <form method="post" action="{{ route('admin.forms.custom.fields.update', [$form->key, $field->id]) }}" class="stacked-form custom-builder-field">
                @csrf
                @method('PUT')
                <label for="field-label-{{ $field->id }}">{{ __('admin.forms.custom.label') }}</label>
                <input id="field-label-{{ $field->id }}" name="label" value="{{ old('label', $field->label) }}" required maxlength="160">
                <label for="field-type-{{ $field->id }}">{{ __('admin.forms.custom.type') }}</label>
                <select id="field-type-{{ $field->id }}" name="type">
                    @foreach (\App\Core\Forms\CustomFormField::TYPES as $type)
                        <option value="{{ $type }}" @selected($field->type === $type)>{{ match ($type) {
                            'short_text' => __('admin.forms.custom.types.short_text'),
                            'long_message' => __('admin.forms.custom.types.long_message'),
                            'email' => __('admin.forms.custom.types.email'),
                            'phone' => __('admin.forms.custom.types.phone'),
                            'single_choice' => __('admin.forms.custom.types.single_choice'),
                            'multiple_choice' => __('admin.forms.custom.types.multiple_choice'),
                            'checkbox' => __('admin.forms.custom.types.checkbox'),
                            default => __('admin.forms.custom.types.date'),
                        } }}</option>
                    @endforeach
                </select>
                <label for="field-help-{{ $field->id }}">{{ __('admin.forms.custom.help') }}</label>
                <input id="field-help-{{ $field->id }}" name="help_text" value="{{ old('help_text', $field->help_text) }}" maxlength="500">
                @if ($field->isChoice())
                    <label for="field-options-{{ $field->id }}">{{ __('admin.forms.custom.options') }}</label>
                    <textarea id="field-options-{{ $field->id }}" name="options_text" rows="3">{{ old('options_text', implode("\n", $field->options ?? [])) }}</textarea>
                @endif
                <label class="inline-check">
                    <input type="checkbox" name="required" value="1" @checked($field->required)>
                    {{ __('admin.forms.custom.required') }}
                </label>
                <div class="actions">
                    <button type="submit">{{ __('admin.forms.custom.save_field') }}</button>
                </div>
            </form>
            <div class="actions">
                <form method="post" action="{{ route('admin.forms.custom.fields.move', [$form->key, $field->id]) }}">
                    @csrf
                    <input type="hidden" name="direction" value="up">
                    <button type="submit">{{ __('admin.forms.custom.move_up') }}</button>
                </form>
                <form method="post" action="{{ route('admin.forms.custom.fields.move', [$form->key, $field->id]) }}">
                    @csrf
                    <input type="hidden" name="direction" value="down">
                    <button type="submit">{{ __('admin.forms.custom.move_down') }}</button>
                </form>
                <form method="post" action="{{ route('admin.forms.custom.fields.destroy', [$form->key, $field->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="danger">{{ __('admin.forms.custom.remove_field') }}</button>
                </form>
            </div>
        @endforeach

        <form method="post" action="{{ route('admin.forms.custom.fields.store', $form->key) }}" class="stacked-form">
            @csrf
            <h3>{{ __('admin.forms.custom.add_field') }}</h3>
            <label for="new-field-label">{{ __('admin.forms.custom.label') }}</label>
            <input id="new-field-label" name="label" value="{{ old('label') }}" required maxlength="160" @error('label') aria-invalid="true" @enderror>
            @error('label')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            <label for="new-field-type">{{ __('admin.forms.custom.type') }}</label>
            <select id="new-field-type" name="type">
                @foreach (\App\Core\Forms\CustomFormField::TYPES as $type)
                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ match ($type) {
                        'short_text' => __('admin.forms.custom.types.short_text'),
                        'long_message' => __('admin.forms.custom.types.long_message'),
                        'email' => __('admin.forms.custom.types.email'),
                        'phone' => __('admin.forms.custom.types.phone'),
                        'single_choice' => __('admin.forms.custom.types.single_choice'),
                        'multiple_choice' => __('admin.forms.custom.types.multiple_choice'),
                        'checkbox' => __('admin.forms.custom.types.checkbox'),
                        default => __('admin.forms.custom.types.date'),
                    } }}</option>
                @endforeach
            </select>
            <label for="new-field-help">{{ __('admin.forms.custom.help') }}</label>
            <input id="new-field-help" name="help_text" value="{{ old('help_text') }}" maxlength="500">
            <label for="new-field-options">{{ __('admin.forms.custom.options') }}</label>
            <textarea id="new-field-options" name="options_text" rows="3">{{ old('options_text') }}</textarea>
            <p class="muted">{{ __('admin.forms.custom.options_help') }}</p>
            <label class="inline-check">
                <input type="checkbox" name="required" value="1" @checked(old('required'))>
                {{ __('admin.forms.custom.required') }}
            </label>
            <div class="actions">
                <button type="submit">{{ __('admin.forms.custom.add_field') }}</button>
            </div>
        </form>

        <form method="post" action="{{ route('admin.forms.custom.settings', $form->key) }}" class="stacked-form">
            @csrf
            @method('PUT')
            <label for="custom-confirmation">{{ __('admin.forms.custom.confirmation') }}</label>
            <textarea id="custom-confirmation" name="confirmation_text" rows="3" maxlength="2000">{{ old('confirmation_text', $customRecord->confirmation_text) }}</textarea>
            <label for="custom-consent">{{ __('admin.forms.custom.consent') }}</label>
            <textarea id="custom-consent" name="consent_text" rows="3" maxlength="5000">{{ old('consent_text', $customRecord->consent_text) }}</textarea>
            <div class="actions">
                <button type="submit">{{ __('admin.forms.custom.save_settings') }}</button>
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="custom-preview-heading">
        <h2 id="custom-preview-heading">{{ __('admin.forms.custom.preview') }}</h2>
        <p class="muted">{{ __('admin.forms.custom.preview_help') }}</p>
        @forelse ($customRecord->fields as $field)
            @include('forms.partials.custom-field', ['field' => $field, 'preview' => true])
        @empty
            <p class="muted">{{ __('admin.forms.show.fields_empty') }}</p>
        @endforelse
    </section>
@endif

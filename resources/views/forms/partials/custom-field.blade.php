@php
    $id = 'custom-field-'.$field->name;
    $preview = $preview ?? false;
@endphp
<div class="custom-form-field">
    @if ($field->type === 'checkbox')
        <label class="inline-check" for="{{ $id }}">
            <input id="{{ $id }}" type="checkbox" name="{{ $field->name }}" value="1" @checked(old($field->name)) @disabled($preview) @required($field->required && ! $preview)>
            {{ $field->label }}@if ($field->required) <span class="required-mark">{{ __('forms.custom.required') }}</span>@endif
        </label>
    @else
        <label for="{{ $id }}">{{ $field->label }}@if ($field->required) <span class="required-mark">{{ __('forms.custom.required') }}</span>@endif</label>
        @if ($field->help_text)
            <p class="muted" id="{{ $id }}-help">{{ $field->help_text }}</p>
        @endif
        @if ($field->type === 'long_message')
            <textarea id="{{ $id }}" name="{{ $field->name }}" rows="5" maxlength="5000" @disabled($preview) @required($field->required && ! $preview) @if ($field->help_text) aria-describedby="{{ $id }}-help" @endif>{{ old($field->name) }}</textarea>
        @elseif ($field->type === 'single_choice')
            <select id="{{ $id }}" name="{{ $field->name }}" @disabled($preview) @required($field->required && ! $preview)>
                <option value="">{{ __('forms.custom.choose') }}</option>
                @foreach ($field->options ?? [] as $option)
                    <option value="{{ $option }}" @selected(old($field->name) === $option)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($field->type === 'multiple_choice')
            <fieldset>
                <legend class="visually-hidden">{{ $field->label }}</legend>
                @foreach ($field->options ?? [] as $index => $option)
                    <label class="inline-check">
                        <input type="checkbox" name="{{ $field->name }}[]" value="{{ $option }}" @checked(in_array($option, old($field->name, []), true)) @disabled($preview)>
                        {{ $option }}
                    </label>
                @endforeach
            </fieldset>
        @else
            <input id="{{ $id }}" name="{{ $field->name }}" value="{{ old($field->name) }}"
                type="{{ match ($field->type) { 'email' => 'email', 'phone' => 'tel', 'date' => 'date', default => 'text' } }}"
                @disabled($preview) @required($field->required && ! $preview)
                @if ($field->help_text) aria-describedby="{{ $id }}-help" @endif>
        @endif
    @endif
    @unless ($preview)
        @error($field->name)
            <p class="alert alert-danger" role="alert">{{ $message }}</p>
        @enderror
    @endunless
</div>

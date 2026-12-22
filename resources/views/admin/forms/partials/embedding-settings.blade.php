@php
    $originText = old('allowed_origins', implode("\n", $embedForm->allowed_origins ?? []));
@endphp

<form method="post" action="{{ route('admin.forms.embedding.update', $form->key) }}" class="stacked-form">
    @csrf
    @method('PUT')

    <label for="allowed-origins">{{ __('admin.forms.embedding.origins') }}</label>
    <textarea id="allowed-origins" name="allowed_origins" rows="6" maxlength="4000" aria-describedby="allowed-origins-help">{{ $originText }}</textarea>
    <p class="muted" id="allowed-origins-help">{{ __('admin.forms.embedding.origins_help') }}</p>
    @error('allowed_origins')
        <p class="alert alert-danger" role="alert">{{ $message }}</p>
    @enderror

    <div class="actions">
        <button type="submit">{{ __('admin.forms.embedding.save') }}</button>
    </div>
</form>

@if (in_array($embedForm->status, ['live', 'paused'], true))
    <form method="post" action="{{ route('admin.forms.embedding.pause', $form->key) }}" class="actions">
        @csrf
        <p class="muted">{{ __('admin.forms.embedding.pause_help') }}</p>
        <button type="submit">
            {{ $embedForm->status === 'paused'
                ? __('admin.forms.embedding.resume')
                : __('admin.forms.embedding.pause') }}
        </button>
    </form>
@endif

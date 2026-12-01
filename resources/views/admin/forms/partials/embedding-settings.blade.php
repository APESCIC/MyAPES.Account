@php
    $embeddingOld = old('embedding_enabled');
    $embeddingOn = $embeddingOld === null
        ? $embedForm->embeddingIsEnabled()
        : filter_var($embeddingOld, FILTER_VALIDATE_BOOLEAN);
    $originText = old('allowed_origins', implode("\n", $embedForm->allowed_origins ?? []));
@endphp

<form method="post" action="{{ route('admin.forms.embedding.update', $form->key) }}" class="stacked-form">
    @csrf
    @method('PUT')

    <input type="hidden" name="embedding_enabled" value="0">
    <label class="inline-check" for="embedding-enabled">
        <input id="embedding-enabled" type="checkbox" name="embedding_enabled" value="1" @checked($embeddingOn)>
        {{ __('admin.forms.embedding.make_embeddable') }}
    </label>
    <p class="muted" id="embedding-enabled-help">{{ __('admin.forms.embedding.make_embeddable_help') }}</p>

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

<form method="post" action="{{ route('admin.forms.embedding.pause', $form->key) }}" class="actions">
    @csrf
    <p class="muted">{{ __('admin.forms.embedding.pause_help') }}</p>
    <button type="submit">
        {{ $embedForm->status === \Plugins\Tickets\Models\TicketEmbedForm::STATUS_PAUSED
            ? __('admin.forms.embedding.resume')
            : __('admin.forms.embedding.pause') }}
    </button>
</form>

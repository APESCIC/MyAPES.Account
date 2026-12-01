@php
    $skinValue = old('theme_skin', $embedForm->embedSkin());
    $modeValue = old('theme_mode', $embedForm->embedMode());
    $skins = \App\Support\Theme\EmbedTheme::skins();
    $modes = \App\Support\Theme\EmbedTheme::modes();
@endphp

<form method="post" action="{{ route('admin.forms.embedding.theme', $form->key) }}" class="stacked-form">
    @csrf
    @method('PUT')
    <h3 id="embed-theme-heading">{{ __('admin.forms.embedding.theme_heading') }}</h3>
    <p class="muted">{{ __('admin.forms.embedding.theme_help') }}</p>

    <label for="theme-skin">{{ __('admin.forms.embedding.theme_skin') }}</label>
    <select id="theme-skin" name="theme_skin">
        @foreach ($skins as $skin => $meta)
            <option value="{{ $skin }}" @selected($skinValue === $skin)>{{ $meta['label'] }}</option>
        @endforeach
    </select>

    <label for="theme-mode">{{ __('admin.forms.embedding.theme_mode') }}</label>
    <select id="theme-mode" name="theme_mode">
        @foreach ($modes as $mode)
            <option value="{{ $mode }}" @selected($modeValue === $mode)>{{ \App\Support\Theme\EmbedTheme::labelForMode($mode) }}</option>
        @endforeach
    </select>

    <div class="actions">
        <button type="submit">{{ __('admin.forms.embedding.theme_save') }}</button>
    </div>
</form>

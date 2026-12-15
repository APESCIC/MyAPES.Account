@php
    $publicKey = e($embedForm->getPublicKey());
    $loader = e(route('embed.forms.loader'));
    $theme = e($embedForm->embedMode());
    $scriptSnippet = <<<HTML
<div data-myapes-form-embed data-public-key="{$publicKey}" data-theme="{$theme}"></div>
<script src="{$loader}" async></script>
HTML;
    $iframeSrc = e(route('embed.forms.show', ['publicKey' => $embedForm->getPublicKey()]));
    $iframeTitle = e($embedForm->name);
    $iframeSnippet = <<<HTML
<iframe src="{$iframeSrc}" title="{$iframeTitle}" loading="lazy" style="width: 100%; min-height: 40rem; border: 0;"></iframe>
HTML;
@endphp

<section aria-labelledby="embed-code-heading">
    <h3 id="embed-code-heading">{{ __('admin.forms.embedding.code_heading') }}</h3>
    <p class="muted">{{ __('admin.forms.embedding.code_help') }}</p>

    <p id="embed-copy-live" class="visually-hidden" aria-live="polite" data-copied="{{ __('admin.forms.embedding.copied') }}"></p>

    <label for="embed-script-snippet">{{ __('admin.forms.embedding.script_label') }}</label>
    <textarea id="embed-script-snippet" readonly rows="4">{{ $scriptSnippet }}</textarea>
    <button type="button" data-copy-snippet="embed-script-snippet">{{ __('admin.forms.embedding.copy_script') }}</button>

    <label for="embed-iframe-snippet">{{ __('admin.forms.embedding.iframe_label') }}</label>
    <textarea id="embed-iframe-snippet" readonly rows="3">{{ $iframeSnippet }}</textarea>
    <button type="button" data-copy-snippet="embed-iframe-snippet">{{ __('admin.forms.embedding.copy_iframe') }}</button>

    @if ($canRotateEmbedKey ?? false)
        <form method="post" action="{{ route('admin.forms.embed-key.rotate', $form->key) }}" class="stacked-form">
            @csrf
            <p role="note">{{ __('admin.forms.embedding.rotate_warning') }}</p>
            <button type="submit">{{ __('admin.forms.embedding.rotate') }}</button>
        </form>
    @endif
</section>

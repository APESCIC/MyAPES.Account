@php
    $scriptSnippet = \Plugins\Tickets\Embed\EmbedSnippets::script($embedForm);
    $iframeSnippet = \Plugins\Tickets\Embed\EmbedSnippets::iframe($embedForm);
@endphp

<section aria-labelledby="embed-code-heading">
    <h3 id="embed-code-heading">{{ __('admin.forms.embedding.code_heading') }}</h3>
    <p class="muted">{{ __('admin.forms.embedding.code_help') }}</p>

    <p id="embed-copy-live" class="visually-hidden" aria-live="polite"></p>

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

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var copied = @json(__('admin.forms.embedding.copied'));
        var live = document.getElementById('embed-copy-live');
        document.querySelectorAll('[data-copy-snippet]').forEach(function (button) {
            button.addEventListener('click', function () {
                var source = document.getElementById(button.getAttribute('data-copy-snippet'));
                if (!source || !live) {
                    return;
                }
                var announce = function () {
                    live.textContent = copied;
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(source.value).then(announce).catch(function () {
                        source.focus();
                        source.select();
                        announce();
                    });
                    return;
                }
                source.focus();
                source.select();
                announce();
            });
        });
    })();
</script>

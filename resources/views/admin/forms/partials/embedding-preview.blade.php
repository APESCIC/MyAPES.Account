@php
    $previewBase = route('admin.forms.embed-preview', $form->key);
@endphp

<section aria-labelledby="embed-preview-heading" data-preview-live>
    <h3 id="embed-preview-heading">{{ __('admin.forms.embedding.preview_heading') }}</h3>
    <p class="muted">{{ __('admin.forms.embedding.preview_help') }}</p>
    <p role="status">{{ __('tickets::embed.preview_banner') }}</p>

    <div class="actions">
        <button type="button" data-preview-width="1280">{{ __('admin.forms.embedding.preview_desktop') }}</button>
        <button type="button" data-preview-width="375">{{ __('admin.forms.embedding.preview_mobile') }}</button>
        <a href="{{ $previewBase }}" target="_blank" rel="noopener" data-preview-open>{{ __('admin.forms.embedding.preview_open') }}</a>
    </div>

    <label for="preview-confirmation">{{ __('admin.forms.embedding.preview_confirmation') }}</label>
    <textarea id="preview-confirmation" rows="3" maxlength="2000" data-preview-wording="confirmation_text">{{ $embedForm->confirmation_text }}</textarea>

    <label for="preview-consent">{{ __('admin.forms.embedding.preview_consent') }}</label>
    <textarea id="preview-consent" rows="3" maxlength="5000" data-preview-wording="consent_text">{{ $embedForm->consent_text }}</textarea>
    <p class="muted">{{ __('admin.forms.embedding.preview_wording_help') }}</p>

    <div data-preview-stage data-width="1280">
        <iframe
            data-embed-preview-frame
            data-preview-base="{{ $previewBase }}"
            src="{{ $previewBase }}"
            title="{{ __('admin.forms.embedding.preview_frame_title') }}"
            style="width: 100%; height: 40rem; border: 0;"
        ></iframe>
    </div>
</section>

<style>
    [data-preview-stage] {
        width: 1280px;
        max-width: 100%;
        margin-inline: auto;
        overflow-x: hidden;
    }
    [data-preview-stage][data-width="375"] {
        width: 375px;
    }
    [data-preview-stage] iframe {
        width: 100%;
        max-width: 100%;
    }
</style>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var frame = document.querySelector('[data-embed-preview-frame]');
        var stage = document.querySelector('[data-preview-stage]');
        if (!frame || !stage) {
            return;
        }
        var base = frame.getAttribute('data-preview-base');
        var openLink = document.querySelector('[data-preview-open]');

        function query() {
            var params = new URLSearchParams();
            var skin = document.querySelector('[name="theme_skin"]');
            var mode = document.querySelector('[name="theme_mode"]');
            var confirmation = document.querySelector('[data-preview-wording="confirmation_text"]');
            var consent = document.querySelector('[data-preview-wording="consent_text"]');
            if (skin) {
                params.set('theme_skin', skin.value);
            }
            if (mode) {
                params.set('theme_mode', mode.value);
            }
            if (confirmation) {
                params.set('confirmation_text', confirmation.value);
            }
            if (consent) {
                params.set('consent_text', consent.value);
            }
            return params.toString();
        }

        function refresh() {
            var next = base + '?' + query();
            frame.src = next;
            if (openLink) {
                openLink.href = next;
            }
        }

        document.querySelectorAll('[data-preview-width]').forEach(function (button) {
            button.addEventListener('click', function () {
                stage.setAttribute('data-width', button.getAttribute('data-preview-width'));
            });
        });

        ['theme_skin', 'theme_mode'].forEach(function (name) {
            var field = document.querySelector('[name="' + name + '"]');
            if (field) {
                field.addEventListener('change', refresh);
                field.addEventListener('input', refresh);
            }
        });
        document.querySelectorAll('[data-preview-wording]').forEach(function (field) {
            field.addEventListener('input', refresh);
        });
    })();
</script>

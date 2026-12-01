<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('admin.forms.embedding.sample_heading') }}</title>
    <style>
        body {
            margin: 0;
            overflow-x: hidden;
            font-family: "Nunito Sans", "Segoe UI", sans-serif;
            background: #f4f7f8;
            color: #14343a;
        }
        .sample {
            width: 1280px;
            max-width: 100%;
            margin-inline: auto;
            padding: 1rem;
            overflow-x: hidden;
            box-sizing: border-box;
        }
        .sample[data-width="375"] {
            width: 375px;
        }
        .sample iframe {
            width: 100%;
            max-width: 100%;
            min-height: 40rem;
            border: 0;
            background: #fff;
        }
        .sample-bar {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <main class="sample" data-preview-stage data-width="1280">
        <p role="status">{{ __('tickets::embed.preview_banner') }}</p>
        <h1>{{ __('admin.forms.embedding.sample_heading') }}</h1>
        <p>{{ __('admin.forms.embedding.sample_intro') }}</p>
        <div class="sample-bar">
            <button type="button" data-preview-width="1280">{{ __('admin.forms.embedding.preview_desktop') }}</button>
            <button type="button" data-preview-width="375">{{ __('admin.forms.embedding.preview_mobile') }}</button>
        </div>
        <iframe
            src="{{ $iframeSrc }}"
            title="{{ __('tickets::embed.title') }}"
            loading="lazy"
            sandbox="allow-scripts allow-forms"
        ></iframe>
    </main>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var stage = document.querySelector('[data-preview-stage]');
            document.querySelectorAll('[data-preview-width]').forEach(function (button) {
                button.addEventListener('click', function () {
                    stage.setAttribute('data-width', button.getAttribute('data-preview-width'));
                });
            });
        })();
    </script>
</body>
</html>

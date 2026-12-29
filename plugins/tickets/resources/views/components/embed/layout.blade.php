@props([
    'parentOrigin' => null,
    'themeSkin' => 'glassy',
    'themeMode' => 'match',
])
@php
    $themeSkin = \App\Support\Theme\EmbedTheme::hasSkin($themeSkin)
        ? $themeSkin
        : \App\Support\Theme\EmbedTheme::DEFAULT_SKIN;
    $themeMode = \App\Support\Theme\EmbedTheme::hasMode($themeMode)
        ? $themeMode
        : \App\Support\Theme\EmbedTheme::DEFAULT_MODE;
    $resolvedTheme = $themeMode === \App\Support\Theme\EmbedTheme::MODE_MATCH ? 'light' : $themeMode;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-skin="{{ $themeSkin }}" data-theme="{{ $resolvedTheme }}" @if ($themeMode === \App\Support\Theme\EmbedTheme::MODE_MATCH) data-theme-mode="match" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('tickets::embed.title') }}</title>
    {{-- Tokens come from ThemeRegistry via the workspace stylesheet (Glassy light and dark). --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($themeMode === \App\Support\Theme\EmbedTheme::MODE_MATCH)
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (function () {
                var media = window.matchMedia('(prefers-color-scheme: dark)');
                function apply() {
                    document.documentElement.setAttribute('data-theme', media.matches ? 'dark' : 'light');
                }
                apply();
                if (media.addEventListener) {
                    media.addEventListener('change', apply);
                }
            })();
        </script>
    @endif
    @stack('head')
</head>
<body class="sg-embed-ticket" data-myapes-embed-root data-ticket-embed @isset($parentOrigin) data-parent-origin="{{ $parentOrigin }}" @endisset>
    <main class="sg-embed-ticket__main sg-content">
        {{ $slot }}
    </main>
    @stack('scripts')
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var root = document.querySelector('[data-myapes-embed-root]');
            if (!root) return;
            var parentOrigin = root.getAttribute('data-parent-origin');
            function post(type, payload) {
                if (!parentOrigin || !window.parent || window.parent === window) return;
                var body = Object.assign({ type: type }, payload || {});
                ['myapes-ticket-embed', 'myapes-form-embed'].forEach(function (source) {
                    window.parent.postMessage(Object.assign({ source: source }, body), parentOrigin);
                });
            }
            function height() {
                post('height', { height: Math.max(document.documentElement.scrollHeight, document.body.scrollHeight) });
            }
            post('ready', {});
            height();
            window.addEventListener('load', height);
            if (window.ResizeObserver) {
                new ResizeObserver(height).observe(document.body);
            }
            @stack('embed_events')
        })();
    </script>
</body>
</html>

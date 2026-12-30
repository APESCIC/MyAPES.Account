<!DOCTYPE html>
<html lang="en-GB" data-live-chat-embed>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('live_chat::plugin.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="live-chat-embed">
    <main class="live-chat-panel" data-live-chat-panel>
        <header>
            <h1>{{ $open ? __('live_chat::ui.embed.welcome') : __('live_chat::ui.embed.offline') }}</h1>
            <button type="button" data-live-chat-close>{{ __('live_chat::ui.embed.close') }}</button>
        </header>
        <p>{{ $open ? $settings->welcome_message : $settings->offline_message }}</p>
        <p><a href="{{ $privacyUrl }}" target="_blank" rel="noopener">{{ __('live_chat::ui.embed.privacy') }}</a></p>
    </main>
</body>
</html>

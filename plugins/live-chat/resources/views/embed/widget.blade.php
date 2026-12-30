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
        <header class="live-chat-panel__header">
            <h1>{{ $open ? __('live_chat::ui.embed.welcome') : __('live_chat::ui.embed.offline') }}</h1>
            <button type="button" data-live-chat-close data-live-chat-first>{{ __('live_chat::ui.embed.close') }}</button>
        </header>
        <p>{{ $open ? $settings->welcome_message : $settings->offline_message }}</p>
        @if ($open && $suggestions !== [])
            <section class="live-chat-suggestions" data-live-chat-suggestions aria-labelledby="live-chat-suggestions-heading">
                <h2 id="live-chat-suggestions-heading">{{ __('live_chat::ui.embed.suggestions') }}</h2>
                <ul>
                    @foreach ($suggestions as $article)
                        <li>
                            <a href="{{ $article['url'] }}" target="_blank" rel="noopener">{{ $article['title'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if ($open)
            <p class="live-chat-closed" data-live-chat-closed hidden>{{ __('live_chat::ui.embed.closed') }}</p>
            <ol class="live-chat-transcript" data-live-chat-transcript aria-live="polite" aria-relevant="additions"></ol>
            <form class="stacked-form live-chat-start" data-live-chat-start>
                <input type="hidden" name="parent_origin" value="{{ $parentOrigin }}">
                <input type="hidden" data-live-chat-submit-token name="embed_submit_token" value="{{ $submitToken }}">
                <div class="live-chat-hp" aria-hidden="true">
                    <label for="live-chat-company">{{ __('live_chat::ui.embed.company') }}</label>
                    <input id="live-chat-company" name="company" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
                </div>
                @if ($signedIn)
                    <p data-live-chat-signed-in>{{ __('live_chat::ui.embed.signed_in', ['name' => $signedIn->name]) }}</p>
                @else
                    @if ($settings->ask_name)
                        <label for="live-chat-name">{{ __('live_chat::ui.embed.name') }}</label>
                        <input id="live-chat-name" name="name" type="text" maxlength="120" autocomplete="name" required>
                    @endif
                    @if ($settings->ask_email)
                        <label for="live-chat-email">{{ __('live_chat::ui.embed.email') }}</label>
                        <input id="live-chat-email" name="email" type="email" maxlength="255" autocomplete="email" required>
                    @endif
                @endif
                <label for="live-chat-message">{{ __('live_chat::ui.embed.message') }}</label>
                <textarea id="live-chat-message" name="message" rows="3" maxlength="4000" required></textarea>
                <button type="submit">{{ __('live_chat::ui.embed.start') }}</button>
            </form>
        @endif
        <p><a href="{{ $privacyUrl }}" target="_blank" rel="noopener">{{ __('live_chat::ui.embed.privacy') }}</a></p>
    </main>
    <script src="{{ url('/embed/chat/widget.js') }}?v={{ filemtime(base_path('plugins/live-chat/resources/js/widget.js')) }}" defer nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}"></script>
</body>
</html>

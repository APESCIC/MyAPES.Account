@extends('layouts.app')

@section('title', __('live_chat::ui.console.heading').' | '.__('workspace.app_name'))

@section('content')
    <div data-live-chat-console data-live-chat-conversation="{{ $conversation->id }}" data-live-chat-poll="{{ route('live-chat.staff.conversations.messages', $conversation) }}">
        <header class="page-heading">
            <div>
                <p class="eyebrow"><a href="{{ route('live-chat.index') }}">{{ __('live_chat::ui.console.back') }}</a></p>
                <h1>{{ $conversation->visitor_name ?: __('live_chat::ui.console.visitor') }}</h1>
                <p>{{ __('live_chat::ui.console.status') }}: {{ $conversation->status }}
                    · {{ __('live_chat::ui.console.assigned') }}: {{ $conversation->assignee?->name ?: __('live_chat::ui.console.unassigned') }}</p>
                <dl class="live-chat-visitor-panel">
                    <div>
                        <dt>{{ __('live_chat::ui.console.visitor_name') }}</dt>
                        <dd>{{ $conversation->visitor_name ?: __('live_chat::ui.console.visitor') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('live_chat::ui.console.visitor_email') }}</dt>
                        <dd>{{ $conversation->visitor_email ?: __('live_chat::ui.console.not_given') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('live_chat::ui.console.account') }}</dt>
                        <dd>{{ $conversation->visitor?->name ?: __('live_chat::ui.console.guest') }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('live_chat::ui.console.website') }}</dt>
                        <dd>{{ $conversation->source_origin ?: __('live_chat::ui.console.not_given') }}</dd>
                    </div>
                </dl>
            </div>
            <div class="live-chat-console-actions">
                <form method="post" action="{{ route('live-chat.presence') }}">
                    @csrf
                    <input type="hidden" name="online" value="{{ $presence->online ? '0' : '1' }}">
                    <button type="submit">{{ $presence->online ? __('live_chat::ui.console.offline') : __('live_chat::ui.console.online') }}</button>
                </form>
                @if ($conversation->status !== 'closed')
                    <form method="post" action="{{ route('live-chat.assign', $conversation) }}">
                        @csrf
                        <button type="submit">{{ __('live_chat::ui.console.assign') }}</button>
                    </form>
                    <form method="post" action="{{ route('live-chat.close', $conversation) }}">
                        @csrf
                        <button type="submit">{{ __('live_chat::ui.console.close') }}</button>
                    </form>
                @endif
                @if ($conversation->ticket_id)
                    <p>{{ __('live_chat::ui.console.ticket_linked', ['id' => $conversation->ticket_id]) }}</p>
                @elseif ($canTurnIntoTicket)
                    <form method="post" action="{{ route('live-chat.ticket', $conversation) }}">
                        @csrf
                        <button type="submit">{{ __('live_chat::ui.console.turn_into_ticket') }}</button>
                    </form>
                @else
                    <p>{{ __('live_chat::ui.console.ticket_needs_email') }}</p>
                @endif
                @if ($conversation->visitor_email)
                    <form method="post" action="{{ route('live-chat.transcript', $conversation) }}">
                        @csrf
                        <button type="submit">{{ __('live_chat::ui.console.email_transcript') }}</button>
                    </form>
                @endif
            </div>
        </header>

        <ol class="live-chat-console-transcript" data-live-chat-console-transcript aria-live="polite" aria-relevant="additions">
            @foreach ($messages as $message)
                <li data-message-id="{{ $message['id'] }}" @if($message['visibility'] === 'internal') data-internal="true" @endif>
                    @if ($message['visibility'] === 'internal')
                        <strong>{{ __('live_chat::ui.console.internal') }}:</strong>
                    @endif
                    {{ $message['body'] }}
                </li>
            @endforeach
        </ol>

        @if ($conversation->status === 'closed')
            <p>{{ __('live_chat::ui.console.closed') }}</p>
        @else
            @if ($savedReplies->isNotEmpty())
                <label for="live-chat-saved-reply">{{ __('live_chat::ui.console.use_saved_reply') }}</label>
                <select id="live-chat-saved-reply" data-live-chat-saved-reply>
                    <option value="">{{ __('live_chat::ui.console.choose_reply') }}</option>
                    @foreach ($savedReplies as $savedReply)
                        <option value="{{ $savedReply->body }}">{{ $savedReply->title }}</option>
                    @endforeach
                </select>
            @endif

            @if ($articles !== [])
                <form method="post" action="{{ route('live-chat.insert-article', $conversation) }}" class="stacked-form">
                    @csrf
                    <label for="live-chat-article">{{ __('live_chat::ui.console.insert_article') }}</label>
                    <select id="live-chat-article" name="slug" required>
                        @foreach ($articles as $article)
                            <option value="{{ $article['slug'] }}">{{ $article['title'] }}</option>
                        @endforeach
                    </select>
                    <button type="submit">{{ __('live_chat::ui.console.insert_article') }}</button>
                </form>
            @endif

            <form method="post" action="{{ route('live-chat.replies', $conversation) }}" class="stacked-form">
                @csrf
                <label for="live-chat-reply">{{ __('live_chat::ui.console.reply') }}</label>
                <textarea id="live-chat-reply" name="message" rows="4" maxlength="4000" required data-live-chat-reply>{{ old('message') }}</textarea>
                <button type="submit">{{ __('live_chat::ui.console.send_reply') }}</button>
            </form>
        @endif

        <form method="post" action="{{ route('live-chat.notes', $conversation) }}" class="stacked-form">
            @csrf
            <label for="live-chat-note">{{ __('live_chat::ui.console.note') }}</label>
            <textarea id="live-chat-note" name="message" rows="3" maxlength="4000" required></textarea>
            <button type="submit">{{ __('live_chat::ui.console.save_note') }}</button>
        </form>
    </div>
    <script src="{{ route('live-chat.console-script') }}?v={{ filemtime(base_path('plugins/live-chat/resources/js/console.js')) }}" defer nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}"></script>
@endsection

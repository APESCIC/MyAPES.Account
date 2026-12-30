@extends('layouts.app')

@section('title', __('live_chat::ui.console.heading').' | '.__('workspace.app_name'))

@section('content')
    <div data-live-chat-console>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('live_chat::plugin.name') }}</p>
                <h1>{{ __('live_chat::ui.console.heading') }}</h1>
            </div>
            <form method="post" action="{{ route('live-chat.presence') }}">
                @csrf
                <input type="hidden" name="online" value="{{ $presence->online ? '0' : '1' }}">
                <button type="submit">{{ $presence->online ? __('live_chat::ui.console.offline') : __('live_chat::ui.console.online') }}</button>
            </form>
        </header>

        <nav class="live-chat-queues" aria-label="{{ __('live_chat::ui.console.heading') }}">
            <a href="{{ route('live-chat.index', ['queue' => 'waiting']) }}" @if($queue === 'waiting') aria-current="page" @endif>{{ __('live_chat::ui.console.waiting') }}</a>
            <a href="{{ route('live-chat.index', ['queue' => 'mine']) }}" @if($queue === 'mine') aria-current="page" @endif>{{ __('live_chat::ui.console.mine') }}</a>
            <a href="{{ route('live-chat.index', ['queue' => 'all']) }}" @if($queue === 'all') aria-current="page" @endif>{{ __('live_chat::ui.console.all') }}</a>
        </nav>

        @if ($conversations->isEmpty())
            <p>{{ __('live_chat::ui.console.empty') }}</p>
        @else
            <ul class="live-chat-queue-list">
                @foreach ($conversations as $conversation)
                    <li>
                        <a href="{{ route('live-chat.show', $conversation) }}">
                            {{ $conversation->visitor_name ?: __('live_chat::ui.console.visitor') }}
                        </a>
                        <span>{{ $conversation->status }}</span>
                        <span>{{ $conversation->assignee?->name ?: __('live_chat::ui.console.unassigned') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', __('live_chat::plugin.name').' | '.__('workspace.app_name'))

@section('content')
    <div data-live-chat-admin>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('live_chat::plugin.name') }}</p>
                <h1>{{ __('live_chat::ui.admin.heading') }}</h1>
                <p>{{ __('live_chat::ui.admin.intro') }}</p>
            </div>
        </header>

        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="notice" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('admin.live-chat.update') }}" class="stacked-form panel">
            @csrf
            @method('PUT')

            <label>
                <input type="checkbox" name="widget_enabled" value="1" @checked(old('widget_enabled', $settings->widget_enabled))>
                {{ __('live_chat::ui.admin.widget_enabled') }}
            </label>

            <label for="live-chat-welcome">{{ __('live_chat::ui.admin.welcome_message') }}</label>
            <textarea id="live-chat-welcome" name="welcome_message" maxlength="500" required>{{ old('welcome_message', $settings->welcome_message) }}</textarea>

            <label for="live-chat-offline">{{ __('live_chat::ui.admin.offline_message') }}</label>
            <textarea id="live-chat-offline" name="offline_message" maxlength="500" required>{{ old('offline_message', $settings->offline_message) }}</textarea>

            <label>
                <input type="checkbox" name="ask_name" value="1" @checked(old('ask_name', $settings->ask_name))>
                {{ __('live_chat::ui.admin.ask_name') }}
            </label>
            <label>
                <input type="checkbox" name="ask_email" value="1" @checked(old('ask_email', $settings->ask_email))>
                {{ __('live_chat::ui.admin.ask_email') }}
            </label>

            <fieldset>
                <legend>{{ __('live_chat::ui.admin.opening_hours') }}</legend>
                <p>{{ __('live_chat::ui.admin.opening_hours_help') }}</p>
                @foreach ($days as $day)
                    @php
                        $row = $settings->opening_hours[$day] ?? null;
                        $closed = ! is_array($row);
                    @endphp
                    <div class="live-chat-hours-row">
                        <span>{{ match ($day) {
                            'mon' => __('live_chat::ui.admin.days.mon'),
                            'tue' => __('live_chat::ui.admin.days.tue'),
                            'wed' => __('live_chat::ui.admin.days.wed'),
                            'thu' => __('live_chat::ui.admin.days.thu'),
                            'fri' => __('live_chat::ui.admin.days.fri'),
                            'sat' => __('live_chat::ui.admin.days.sat'),
                            default => __('live_chat::ui.admin.days.sun'),
                        } }}</span>
                        <label>
                            <input type="checkbox" name="hours[{{ $day }}][closed]" value="1" @checked(old('hours.'.$day.'.closed', $closed))>
                            {{ __('live_chat::ui.admin.closed') }}
                        </label>
                        <label for="hours-{{ $day }}-open">{{ __('live_chat::ui.admin.open') }}</label>
                        <input id="hours-{{ $day }}-open" type="time" name="hours[{{ $day }}][open]" value="{{ old('hours.'.$day.'.open', $row['open'] ?? '09:00') }}">
                        <label for="hours-{{ $day }}-close">{{ __('live_chat::ui.admin.close') }}</label>
                        <input id="hours-{{ $day }}-close" type="time" name="hours[{{ $day }}][close]" value="{{ old('hours.'.$day.'.close', $row['close'] ?? '17:00') }}">
                    </div>
                @endforeach
            </fieldset>

            <label for="live-chat-origins">{{ __('live_chat::ui.admin.allowed_websites') }}</label>
            <p>{{ __('live_chat::ui.admin.allowed_websites_help') }}</p>
            <textarea id="live-chat-origins" name="allowed_origins" rows="4">{{ old('allowed_origins', $originsText) }}</textarea>

            <label for="live-chat-retention">{{ __('live_chat::ui.admin.retention_months') }}</label>
            <input id="live-chat-retention" type="number" name="retention_months" min="1" max="36" value="{{ old('retention_months', $settings->retention_months) }}" required>

            <button type="submit">{{ __('live_chat::ui.admin.save') }}</button>
        </form>

        <section class="panel" aria-labelledby="live-chat-saved-heading">
            <h2 id="live-chat-saved-heading">{{ __('live_chat::ui.admin.saved_replies') }}</h2>
            <ul>
                @foreach ($savedReplies as $savedReply)
                    <li>
                        <strong>{{ $savedReply->title }}</strong>
                        <p>{{ $savedReply->body }}</p>
                        <form method="post" action="{{ route('admin.live-chat.saved-replies.destroy', $savedReply) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit">{{ __('live_chat::ui.admin.saved_reply_delete') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('admin.live-chat.saved-replies.store') }}" class="stacked-form">
                @csrf
                <label for="live-chat-saved-title">{{ __('live_chat::ui.admin.saved_reply_title') }}</label>
                <input id="live-chat-saved-title" name="title" maxlength="120" required>
                <label for="live-chat-saved-body">{{ __('live_chat::ui.admin.saved_reply_body') }}</label>
                <textarea id="live-chat-saved-body" name="body" rows="3" maxlength="4000" required></textarea>
                <button type="submit">{{ __('live_chat::ui.admin.saved_reply_add') }}</button>
            </form>
        </section>

        <section class="panel" aria-labelledby="live-chat-code-heading">
            <h2 id="live-chat-code-heading">{{ __('live_chat::ui.admin.widget_code') }}</h2>
            <p>{{ __('live_chat::ui.admin.widget_code_help') }}</p>
            <pre><code>{{ $snippet }}</code></pre>
        </section>
    </div>
@endsection

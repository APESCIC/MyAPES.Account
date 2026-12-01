@props(['soft' => false])
@php
    $pushAvailable = app(\App\Core\Push\VapidCredentials::class)->isConfigured();
    $pushConfig = [
        'available' => $pushAvailable,
        'vapidUrl' => route('push.vapid-public-key'),
        'storeUrl' => route('push.subscriptions.store'),
        'destroyUrl' => route('push.subscriptions.destroy'),
        'messages' => [
            'unsupported' => __('push.device.status_unsupported'),
            'home_screen' => __('push.device.status_home_screen'),
            'default' => __('push.device.status_default'),
            'granted' => __('push.device.status_granted'),
            'blocked' => __('push.device.status_blocked'),
            'subscribed' => __('push.device.status_subscribed'),
            'turned_off' => __('push.device.status_turned_off'),
            'dismissed' => __('push.device.status_dismissed'),
            'waiting' => __('push.device.status_waiting'),
            'unavailable' => __('push.device.status_unavailable'),
            'error' => __('push.device.status_error'),
        ],
    ];
@endphp
<div
    @class([
        'push-device',
        'push-device--soft' => $soft,
    ])
    data-push-device
    @if($soft) data-push-soft-prompt hidden @endif
    data-push-config='@json($pushConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)'
>
    @if($soft)
        <x-alert tone="info" class="push-device__alert">
            <p><strong>{{ __('push.soft.title') }}</strong></p>
            <p class="muted">{{ __('push.soft.lead') }}</p>
        </x-alert>
    @else
        <h2 class="push-device__heading">{{ __('push.device.heading') }}</h2>
        <p class="muted push-device__intro">{{ __('push.device.intro') }}</p>
    @endif

    {{-- One visible status line for every outcome (#1082); state regions hold extra content only. --}}
    <p class="push-device__status" role="status" aria-live="polite" data-push-status>@unless($pushAvailable){{ __('push.device.status_unavailable') }}@endunless</p>

    @unless($pushAvailable)
        <div data-push-state="unavailable"></div>
    @endunless

    <div data-push-state="unsupported" hidden></div>

    <div data-push-state="home_screen" hidden>
        <x-push.home-screen-guide />
    </div>

    <div data-push-state="default" hidden></div>

    <div data-push-state="granted" hidden></div>

    <div data-push-state="waiting" hidden></div>

    <div data-push-state="blocked" hidden>
        <ul class="push-device__unblock-list">
            <li><strong>{{ __('push.device.unblock_chrome_label') }}</strong> {{ __('push.device.unblock_chrome') }}</li>
            <li><strong>{{ __('push.device.unblock_edge_label') }}</strong> {{ __('push.device.unblock_edge') }}</li>
            <li><strong>{{ __('push.device.unblock_firefox_label') }}</strong> {{ __('push.device.unblock_firefox') }}</li>
            <li><strong>{{ __('push.device.unblock_safari_label') }}</strong> {{ __('push.device.unblock_safari') }}</li>
        </ul>
    </div>

    <div data-push-state="subscribed" hidden></div>

    <div class="push-device__actions" data-push-actions @unless($pushAvailable) hidden @endunless>
        <x-button type="button" variant="primary" size="sm" data-push-turn-on icon="bell">
            {{ __('push.device.turn_on') }}
        </x-button>
        <x-button type="button" variant="secondary" size="sm" data-push-turn-off hidden icon="bell">
            {{ __('push.device.turn_off') }}
        </x-button>
        @if($soft)
            <x-button type="button" variant="ghost" size="sm" data-push-not-now>
                {{ __('push.soft.not_now') }}
            </x-button>
        @endif
    </div>
</div>
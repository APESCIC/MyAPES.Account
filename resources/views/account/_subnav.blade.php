@php($active = $activeAccountTab ?? 'account')
<nav class="admin-subnav" aria-label="{{ __('account.settings.tabs_label') }}">
    <a href="{{ route('account.show') }}" @if($active === 'account') aria-current="page" @endif>{{ __('account.settings.tabs.data') }}</a>
    <a href="{{ route('account.profile') }}" @if($active === 'profile') aria-current="page" @endif>{{ __('account.settings.tabs.profile') }}</a>
    <a href="{{ route('account.security') }}" @if($active === 'security') aria-current="page" @endif>{{ __('account.settings.tabs.security') }}</a>
    <a href="{{ route('account.requests') }}" @if($active === 'requests') aria-current="page" @endif>{{ __('account.settings.tabs.requests') }}</a>
    <a href="{{ route('account.consents') }}" @if($active === 'consents') aria-current="page" @endif>{{ __('account.settings.tabs.consents') }}</a>
    <a href="{{ route('account.download') }}" @if($active === 'download') aria-current="page" @endif>{{ __('account.settings.tabs.download') }}</a>
    <a href="{{ route('account.privacy') }}" @if($active === 'privacy') aria-current="page" @endif>{{ __('account.settings.tabs.privacy') }}</a>
</nav>

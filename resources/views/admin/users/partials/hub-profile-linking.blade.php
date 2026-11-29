@php
    $accountUser = $accountUser ?? ($managedUser ?? $client);
    $canLink = $hubCanManageProfileLinking ?? false;
    $openLink = $hubOpenProfileLink ?? null;
    $linkRoute = $hubProfileLinkRoute ?? 'clients.link-profile';
    $unlinkRoute = $hubProfileUnlinkRoute ?? 'clients.unlink-profile';
    $routeParam = $hubProfileLinkParam ?? 'client';
@endphp
@if($canLink)
    @if($openLink === null)
        <section class="panel" aria-labelledby="hub-link-profile-title" data-hub-link-profile>
            <h2 id="hub-link-profile-title">{{ __('profile_matching.link.heading') }}</h2>
            <p class="muted">{{ __('profile_matching.link.intro') }}</p>
            <p class="actions">
                <a class="button" href="{{ route($linkRoute, [$routeParam => $accountUser]) }}">{{ __('profile_matching.link.action') }}</a>
            </p>
        </section>
    @elseif($openLink->canUnlink())
        <section class="panel" aria-labelledby="hub-unlink-profile-title" data-hub-unlink-profile>
            <h2 id="hub-unlink-profile-title">{{ __('profile_matching.unlink.heading') }}</h2>
            <p class="muted">{{ __('profile_matching.unlink.intro') }}</p>
            <p class="muted">
                {{ __('profile_matching.unlink.linked_at', ['date' => $openLink->linked_at?->timezone(config('app.timezone'))->format('j M Y H:i') ?? '—']) }}
                ·
                {{ __('profile_matching.unlink.window', ['date' => $openLink->linked_at?->copy()->addDays(\App\Core\Accounts\ProfileLink::UNLINK_WINDOW_DAYS)->timezone(config('app.timezone'))->format('j M Y') ?? '—']) }}
            </p>
            <form method="post" action="{{ route($unlinkRoute, [$routeParam => $accountUser]) }}">
                @csrf
                <input type="hidden" name="profile_link_id" value="{{ $openLink->id }}">
                <label for="unlink-reason">{{ __('profile_matching.unlink.reason') }}</label>
                <textarea id="unlink-reason" name="reason" required maxlength="500">{{ old('reason') }}</textarea>
                <label class="inline-check">
                    <input type="checkbox" name="confirm_unlink" value="1" required>
                    <span>{{ __('profile_matching.unlink.confirm') }}</span>
                </label>
                <p class="actions">
                    <button type="submit" class="button button-danger">{{ __('profile_matching.unlink.action') }}</button>
                </p>
            </form>
        </section>
    @endif
@endif

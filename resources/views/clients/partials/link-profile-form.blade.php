@if($confirmed ?? false)
    <section class="panel" aria-labelledby="link-profile-confirm-title">
        <h2 id="link-profile-confirm-title">{{ __('profile_matching.link.confirm_heading') }}</h2>
        <p class="muted">{{ __('profile_matching.link.confirm_intro') }}</p>
        <table class="data-table profile-match-compare">
            <thead>
                <tr>
                    <th scope="col">{{ __('profile_matching.field_column') }}</th>
                    <th scope="col">{{ __('profile_matching.match_queue.account_column') }}</th>
                    <th scope="col">{{ __('profile_matching.match_queue.profile_column') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($fields as $field)
                    <tr @class(['profile-match-compare--differs' => $field['differs'] ?? false])>
                        <th scope="row">{{ $field['label'] }}</th>
                        <td>{{ $field['account'] ?? __('profile_matching.link.blank') }}</td>
                        <td>{{ $field['profile'] ?? __('profile_matching.link.blank') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <form method="post" action="{{ route($storeRoute, [$showRouteParam => $anchor]) }}">
            @csrf
            <input type="hidden" name="counterpart_id" value="{{ $counterpart->id }}">
            <label for="link-reason">{{ __('profile_matching.match_queue.reason') }}</label>
            <textarea id="link-reason" name="reason" required maxlength="500">{{ old('reason') }}</textarea>
            <p class="muted">{{ __('profile_matching.match_queue.reason_help') }}</p>
            <label class="inline-check">
                <input type="checkbox" name="confirm_link" value="1" required @checked(old('confirm_link'))>
                <span>{{ __('profile_matching.link.confirm') }}</span>
            </label>
            <div class="actions">
                <button type="submit">{{ __('profile_matching.link.submit') }}</button>
            </div>
        </form>
    </section>
@else
    <section class="panel" aria-labelledby="link-profile-search-title">
        <h2 id="link-profile-search-title">{{ __('profile_matching.link.heading') }}</h2>
        <p class="muted">{{ __('profile_matching.link.intro') }}</p>
        <form method="get" action="{{ route($linkRoute ?? 'clients.link-profile', [$showRouteParam => $anchor]) }}">
            <label for="counterpart_id">{{ __('profile_matching.link.counterpart_id') }}</label>
            <input id="counterpart_id" name="counterpart_id" type="number" min="1" required value="{{ old('counterpart_id') }}">
            <p class="muted">{{ __('profile_matching.link.counterpart_help') }}</p>
            <div class="actions">
                <button type="submit">{{ __('profile_matching.link.continue') }}</button>
            </div>
        </form>
    </section>
@endif
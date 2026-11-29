@php
    $approveRoute = $approveRoute ?? 'clients.match-suggestions.approve';
    $rejectRoute = $rejectRoute ?? 'clients.match-suggestions.reject';
    $accountShowRoute = $accountShowRoute ?? 'clients.show';
    $accountShowParam = $accountShowParam ?? 'client';
    $profileShowRoute = $profileShowRoute ?? 'clients.show';
    $profileShowParam = $profileShowParam ?? 'client';
@endphp

@if($suggestions->isEmpty())
    <p class="muted">{{ __('profile_matching.match_queue.empty') }}</p>
@else
    @foreach($suggestions as $row)
        @php
            /** @var array{suggestion: \App\Core\Accounts\ProfileMatchSuggestion, fields: list<array<string, mixed>>} $row */
            $suggestion = $row['suggestion'];
            $fields = $row['fields'];
            $account = $suggestion->accountUser;
            $profile = $suggestion->profileUser;
        @endphp
        <section class="panel profile-match-suggestion" aria-labelledby="suggestion-{{ $suggestion->id }}-title">
            <h2 id="suggestion-{{ $suggestion->id }}-title">
                {{ __('profile_matching.match_queue.score') }}: {{ $suggestion->score }}
                · {{ __('profile_matching.match_queue.strength') }}: {{ $suggestion->strength }}
            </h2>
            <p class="muted">
                <a href="{{ route($accountShowRoute, [$accountShowParam => $account]) }}">{{ __('profile_matching.match_queue.view_account') }}</a>
                ·
                <a href="{{ route($profileShowRoute, [$profileShowParam => $profile]) }}">{{ __('profile_matching.match_queue.view_profile') }}</a>
            </p>
            @if(is_array($suggestion->matched_fields) && $suggestion->matched_fields !== [])
                <p><strong>{{ __('profile_matching.match_queue.matched_fields') }}:</strong>
                    {{ collect($suggestion->matched_fields)->implode(', ') }}
                </p>
            @endif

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

            <input type="hidden" name="_token" value="{{ csrf_token() }}" disabled>
            <div class="profile-match-suggestion__actions">
                <form method="post" action="{{ route($approveRoute, $suggestion) }}" class="profile-match-suggestion__approve">
                    @csrf
                    <label for="approve-reason-{{ $suggestion->id }}">{{ __('profile_matching.match_queue.reason') }}</label>
                    <textarea id="approve-reason-{{ $suggestion->id }}" name="reason" required maxlength="500">{{ old('reason') }}</textarea>
                    <p class="muted">{{ __('profile_matching.match_queue.reason_help') }}</p>
                    <div class="actions">
                        <button type="submit">{{ __('profile_matching.match_queue.approve') }}</button>
                    </div>
                </form>
                <form method="post" action="{{ route($rejectRoute, $suggestion) }}" class="profile-match-suggestion__reject">
                    @csrf
                    <label for="reject-reason-{{ $suggestion->id }}">{{ __('profile_matching.match_queue.reason') }}</label>
                    <textarea id="reject-reason-{{ $suggestion->id }}" name="reason" required maxlength="500"></textarea>
                    <div class="actions">
                        <button class="danger-btn" type="submit">{{ __('profile_matching.match_queue.reject') }}</button>
                    </div>
                </form>
            </div>
        </section>
    @endforeach

    {{ $suggestions->withQueryString()->links() }}
@endif
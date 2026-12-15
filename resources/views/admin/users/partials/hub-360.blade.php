<section class="panel stack-spaced" aria-labelledby="hub-360-title" data-hub-360>
    <h2 id="hub-360-title">{{ __('admin.users.hub.person_360.heading') }}</h2>
    <p class="muted">{{ __('admin.users.hub.person_360.intro') }}</p>

    <div class="stack-spaced" data-hub-consents>
        <h3>{{ __('admin.users.hub.person_360.consents') }}</h3>
        @if($hubConsents === null)
            <p class="muted">{{ __('admin.users.hub.records.hidden') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.users.hub.person_360.channel') }}</th>
                        <th scope="col">{{ __('admin.users.hub.person_360.status') }}</th>
                        <th scope="col">{{ __('admin.users.hub.person_360.changed') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($hubConsents['channels'] as $channel => $granted)
                        <tr>
                            <td>{{ str($channel)->replace('_', ' ')->title() }}</td>
                            <td>
                                <span class="status">
                                    {{ $granted
                                        ? __('admin.users.hub.person_360.granted')
                                        : __('admin.users.hub.person_360.not_granted') }}
                                </span>
                            </td>
                            <td>
                                {{ $hubConsents['changed_at'][$channel]
                                    ? \Illuminate\Support\Carbon::parse($hubConsents['changed_at'][$channel])->diffForHumans()
                                    : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($hubConsents['policy_version'])
                <p class="muted">
                    {{ __('admin.users.hub.person_360.policy_version') }}:
                    {{ $hubConsents['policy_version'] }}
                </p>
            @endif
        @endif
    </div>

    <div class="stack-spaced" data-hub-documents>
        <h3>{{ __('admin.users.hub.records.documents') }}</h3>
        @php($docs = $hubRecentDocuments ?? null)
        @if($docs === null)
            <p class="muted">{{ __('admin.users.hub.records.hidden') }}</p>
        @elseif($docs->total() === 0)
            <p class="muted">{{ __('admin.users.hub.records.empty') }}</p>
        @else
            <ul class="stack-spaced">
                @foreach($docs->take(5) as $row)
                    <li>
                        @if(($row['url'] ?? '#') !== '#')
                            <a href="{{ $row['url'] }}">{{ $row['label'] }}</a>
                        @else
                            {{ $row['label'] }}
                        @endif
                        <span class="muted"> — {{ $row['status'] }}</span>
                    </li>
                @endforeach
            </ul>
            <p>
                <a href="?tab=records#hub-records-documents">{{ __('admin.users.hub.person_360.view_all_documents') }}</a>
            </p>
        @endif
    </div>
</section>

<section class="panel" aria-labelledby="form-history-heading">
    <h2 id="form-history-heading">{{ __('admin.forms.tabs.history') }}</h2>
    <p class="muted">{{ __('admin.forms.show.history_help') }}</p>
    @if ($historyEntries->isEmpty())
        <p class="muted">{{ __('admin.forms.show.history_empty') }}</p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.forms.history.when') }}</th>
                    <th scope="col">{{ __('admin.forms.history.who') }}</th>
                    <th scope="col">{{ __('admin.forms.history.event') }}</th>
                    <th scope="col">{{ __('admin.forms.history.details') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($historyEntries as $entry)
                    <tr>
                        <td>{{ $entry->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                        <td>
                            {{ $entry->user?->name ?? '—' }}
                            @if (! empty($entry->context['actor_capacity']))
                                <span class="muted">({{ match ($entry->context['actor_capacity']) {
                                    'administrator' => __('admin.forms.history.capacity.administrator'),
                                    'forms_manager' => __('admin.forms.history.capacity.forms_manager'),
                                    default => __('admin.forms.history.capacity.unknown'),
                                } }})</span>
                            @endif
                        </td>
                        <td>{{ $entry->event }}</td>
                        <td>
                            @if (! empty($entry->context['status']))
                                {{ __('admin.forms.history.status', ['status' => $entry->context['status']]) }}
                            @elseif (! empty($entry->context['name']))
                                {{ $entry->context['name'] }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
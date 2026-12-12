@php
    /** @var \Illuminate\Support\Collection<int, \App\Core\Forms\FormDefinition> $forms */
    $showOwner = $showOwner ?? true;
@endphp
@if ($forms->isEmpty())
    <p class="muted">{{ __('admin.forms.empty') }}</p>
@else
    <table class="data-table" data-forms-table>
        <thead>
            <tr>
                <th scope="col">{{ __('admin.forms.columns.form') }}</th>
                <th scope="col">{{ __('admin.forms.columns.type') }}</th>
                @if ($showOwner)
                    <th scope="col">{{ __('admin.forms.columns.owner') }}</th>
                @endif
                <th scope="col">{{ __('admin.forms.columns.status') }}</th>
                <th scope="col">{{ __('admin.forms.columns.embedding') }}</th>
                <th scope="col">{{ __('admin.forms.columns.submissions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($forms as $form)
                @php
                    $owner = $form->ownerModule ?? $form->ownerPlugin ?? __('admin.forms.owner_core');
                    $count = $form->submissionsInLast30Days();
                    $embeddingLabel = $form->external
                        ? __('admin.forms.embedding.external')
                        : ($form->embeddable ? __('admin.forms.embedding.yes') : __('admin.forms.embedding.no'));
                @endphp
                <tr data-form-key="{{ $form->key }}">
                    <td>
                        <a href="{{ route('admin.forms.show', $form->key) }}">{{ $form->name }}</a>
                        @if ($form->publicUrl)
                            <div class="muted"><a href="{{ $form->publicUrl }}" target="_blank" rel="noopener">{{ $form->publicUrl }}</a></div>
                        @endif
                    </td>
                    <td>{{ __("admin.forms.types.{$form->type}") }}</td>
                    @if ($showOwner)
                        <td>{{ $owner }}</td>
                    @endif
                    <td>{{ __("admin.forms.statuses.{$form->status}") }}</td>
                    <td>{{ $embeddingLabel }}</td>
                    <td>
                        @if ($form->external)
                            —
                        @elseif ($form->submissionsUrl !== null && $count !== null)
                            <a href="{{ $form->submissionsUrl }}">{{ $count }}</a>
                        @elseif ($count !== null)
                            {{ $count }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

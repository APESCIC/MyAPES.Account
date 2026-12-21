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
                <th scope="col">{{ __('admin.forms.columns.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($forms as $form)
                @php
                    $owner = $form->ownerModule ?? $form->ownerPlugin ?? __('admin.forms.owner_core');
                    $count = $form->submissionsInLast30Days();
                    $embeddingLabel = match ($form->hubEmbeddingState()) {
                        'link' => __('admin.forms.embedding.link'),
                        'paused' => __('admin.forms.embedding.paused'),
                        'ready' => __('admin.forms.embedding.ready'),
                        default => __('admin.forms.embedding.not_embeddable'),
                    };
                @endphp
                <tr data-form-key="{{ $form->key }}">
                    <td data-label="{{ __('admin.forms.columns.form') }}">
                        <a href="{{ route('admin.forms.show', $form->key) }}">{{ $form->name }}</a>
                        @if ($form->isDefault)
                            <span class="form-default-tag">{{ __('admin.forms.default_tag') }}</span>
                        @endif
                        @if ($form->publicUrl)
                            <div class="muted"><a href="{{ $form->publicUrl }}" target="_blank" rel="noopener">{{ $form->publicUrl }}</a></div>
                        @endif
                    </td>
                    <td data-label="{{ __('admin.forms.columns.type') }}">
                        <span class="form-type-badge">{{ __("admin.forms.types.{$form->type}") }}</span>
                    </td>
                    @if ($showOwner)
                        <td data-label="{{ __('admin.forms.columns.owner') }}">{{ $owner }}</td>
                    @endif
                    <td data-label="{{ __('admin.forms.columns.status') }}">{{ __("admin.forms.statuses.{$form->status}") }}</td>
                    <td data-label="{{ __('admin.forms.columns.embedding') }}">{{ $embeddingLabel }}</td>
                    <td data-label="{{ __('admin.forms.columns.submissions') }}">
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
                    <td data-label="{{ __('admin.forms.columns.actions') }}" class="forms-row-actions">
                        <a href="{{ route('admin.forms.show', $form->key) }}">{{ __('admin.forms.actions.open') }}</a>
                        @if ($form->canCopyFromHub())
                            <form method="post" action="{{ route('admin.forms.copy', $form->key) }}">
                                @csrf
                                <button type="submit" class="button-link">{{ $form->isDefault ? __('admin.forms.make_a_copy') : __('admin.forms.actions.copy') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

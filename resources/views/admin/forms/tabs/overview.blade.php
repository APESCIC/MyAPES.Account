<section class="panel" aria-labelledby="form-overview-heading">
    <h2 id="form-overview-heading">{{ __('admin.forms.tabs.overview') }}</h2>
    <p class="muted">{{ __('admin.forms.show.overview_help') }}</p>
    <dl class="definition-list">
        <div>
            <dt>{{ __('admin.forms.show.form_key') }}</dt>
            <dd><code>{{ $form->key }}</code></dd>
        </div>
        <div>
            <dt>{{ __('admin.forms.columns.type') }}</dt>
            <dd>{{ __("admin.forms.types.{$form->type}") }}</dd>
        </div>
        <div>
            <dt>{{ __('admin.forms.columns.owner') }}</dt>
            <dd>{{ $form->ownerModule ?? $form->ownerPlugin ?? __('admin.forms.owner_core') }}</dd>
        </div>
        <div>
            <dt>{{ __('admin.forms.columns.status') }}</dt>
            <dd>{{ __("admin.forms.statuses.{$form->status}") }}</dd>
        </div>
        <div>
            <dt>{{ __('admin.forms.columns.embedding') }}</dt>
            <dd>
                @if ($form->external)
                    {{ __('admin.forms.embedding.external') }}
                @elseif ($form->embeddable)
                    {{ __('admin.forms.embedding.yes') }}
                @else
                    {{ __('admin.forms.embedding.no') }}
                @endif
            </dd>
        </div>
        @if ($form->publicUrl)
            <div>
                <dt>{{ __('admin.forms.show.public_url') }}</dt>
                <dd><a href="{{ $form->publicUrl }}" target="_blank" rel="noopener">{{ $form->publicUrl }}</a></dd>
            </div>
        @endif
        @if (($embedForm ?? null) && ($canFormsAdmin ?? false))
            <div>
                <dt>{{ __('admin.forms.show.public_key') }}</dt>
                <dd><code>{{ $embedForm->public_key }}</code></dd>
            </div>
        @endif
    </dl>
    @if ($form->external)
        <p class="muted">{{ __('admin.forms.show.external_only') }}</p>
    @endif
</section>

@if ($canManageTicketCopy ?? false)
    @include('admin.forms.partials.ticket-copy-manage', [
        'form' => $form,
        'embedForm' => $embedForm ?? null,
        'ticketServiceOptions' => $ticketServiceOptions ?? [],
    ])
@endif

@include('admin.forms.partials.recruitment-form-manage')

@include('admin.forms.partials.default-form-manage')
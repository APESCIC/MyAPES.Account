@php
    $showDefaultManage = ($form->isDefault ?? false)
        && ! str_starts_with($form->key, 'recruitment.form.')
        && $form->key !== 'tickets.open-a-ticket'
        && ! str_starts_with($form->key, 'tickets.embed.');
    $showRename = ! ($form->isDefault ?? false) && (
        str_starts_with($form->key, 'custom.form.')
        || str_starts_with($form->key, 'recruitment.form.')
        || str_starts_with($form->key, 'tickets.embed.')
    );
@endphp

@if ($showDefaultManage)
    <section class="panel" aria-labelledby="default-form-manage-heading">
        <h2 id="default-form-manage-heading">{{ __('admin.forms.default_tag') }}</h2>
        <p class="muted">{{ __('admin.forms.default_help') }}</p>
        <form method="post" action="{{ route('admin.forms.hub-status', $form->key) }}" class="actions">
            @csrf
            <button type="submit">
                {{ $form->status === 'paused' ? __('admin.forms.copies.resume') : __('admin.forms.copies.pause') }}
            </button>
        </form>
    </section>
@endif

@if ($form->key === 'tickets.open-a-ticket')
    <section class="panel" aria-labelledby="default-ticket-pause-heading">
        <h2 id="default-ticket-pause-heading">{{ __('admin.forms.default_tag') }}</h2>
        <p class="muted">{{ __('admin.forms.default_help') }}</p>
        <form method="post" action="{{ route('admin.forms.hub-status', $form->key) }}" class="actions">
            @csrf
            <button type="submit">
                {{ $form->status === 'paused' ? __('admin.forms.copies.resume') : __('admin.forms.copies.pause') }}
            </button>
        </form>
    </section>
@endif

@if (($customRecord ?? null) && $customRecord->status === 'draft' && $customRecord->form_type !== 'bookings')
    <section class="panel" aria-labelledby="custom-publish-heading">
        <h2 id="custom-publish-heading">{{ __('admin.forms.custom.publish') }}</h2>
        <form method="post" action="{{ route('admin.forms.custom.publish', $form->key) }}" class="actions">
            @csrf
            <button type="submit">{{ __('admin.forms.custom.publish') }}</button>
        </form>
    </section>
@endif

@if ($showRename)
    <section class="panel" aria-labelledby="rename-form-heading">
        <h2 id="rename-form-heading">{{ __('admin.forms.rename') }}</h2>
        <form method="post" action="{{ route('admin.forms.rename', $form->key) }}" class="stacked-form">
            @csrf
            @method('PUT')
            <label for="rename-form-name">{{ __('admin.forms.copies.name') }}</label>
            <input id="rename-form-name" name="name" value="{{ old('name', $form->name) }}" required maxlength="120">
            <div class="actions">
                <button type="submit">{{ __('admin.forms.save_name') }}</button>
            </div>
        </form>
        @if (str_starts_with($form->key, 'custom.form.'))
            <form method="post" action="{{ route('admin.forms.custom.destroy', $form->key) }}" class="actions">
                @csrf
                @method('DELETE')
                <button type="submit" class="danger">{{ __('admin.forms.copies.delete') }}</button>
            </form>
        @endif
    </section>
@endif

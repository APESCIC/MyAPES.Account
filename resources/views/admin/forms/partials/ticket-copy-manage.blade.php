@php
    $defaultServices = $embedForm?->enabled_services ?? array_keys($ticketServiceOptions);
@endphp

<section class="panel" aria-labelledby="ticket-copy-manage-heading">
    <h2 id="ticket-copy-manage-heading">{{ __('admin.forms.copies.manage_heading') }}</h2>
    <p class="muted">{{ __('admin.forms.copies.manage_help') }}</p>

    @if ($embedForm)
        <form method="post" action="{{ route('admin.forms.ticket-copy.update', $form->key) }}" class="stacked-form">
            @csrf
            @method('PUT')
            <label for="copy-name">{{ __('admin.forms.copies.name') }}</label>
            <input id="copy-name" name="name" value="{{ old('name', $embedForm->name) }}" required maxlength="120">

            <fieldset>
                <legend>{{ __('admin.forms.copies.services') }}</legend>
                @foreach ($ticketServiceOptions as $key => $label)
                    <label class="inline-check">
                        <input type="checkbox" name="enabled_services[]" value="{{ $key }}" @checked(in_array($key, old('enabled_services', $defaultServices), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>

            <label for="copy-confirmation">{{ __('admin.forms.copies.confirmation') }}</label>
            <textarea id="copy-confirmation" name="confirmation_text" rows="4" maxlength="2000">{{ old('confirmation_text', $embedForm->confirmation_text) }}</textarea>

            <div class="actions">
                <button type="submit">{{ __('admin.forms.copies.save') }}</button>
            </div>
        </form>

        <form method="post" action="{{ route('admin.forms.ticket-copy.pause', $form->key) }}" class="actions">
            @csrf
            <button type="submit">{{ $embedForm->is_active ? __('admin.forms.copies.pause') : __('admin.forms.copies.resume') }}</button>
        </form>

        @if ($canFormsAdmin ?? false)
            <form method="post" action="{{ route('admin.forms.ticket-copy.destroy', $form->key) }}" class="stacked-form" data-confirm-delete>
                @csrf
                @method('DELETE')
                <p>{{ __('admin.forms.copies.delete_help') }}</p>
                <label for="confirm-name">{{ __('admin.forms.copies.delete_confirm', ['name' => $embedForm->name]) }}</label>
                <input id="confirm-name" name="confirm_name" autocomplete="off" required>
                <button type="submit" class="danger">{{ __('admin.forms.copies.delete') }}</button>
            </form>
        @endif
    @else
        <form method="post" action="{{ route('admin.forms.copy', $form->key) }}" class="stacked-form">
            @csrf
            <label for="new-copy-name">{{ __('admin.forms.copies.name') }}</label>
            <input id="new-copy-name" name="name" value="{{ old('name') }}" required maxlength="120">

            <fieldset>
                <legend>{{ __('admin.forms.copies.services') }}</legend>
                @foreach ($ticketServiceOptions as $key => $label)
                    <label class="inline-check">
                        <input type="checkbox" name="enabled_services[]" value="{{ $key }}" @checked(in_array($key, old('enabled_services', $defaultServices), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>

            <label for="new-copy-confirmation">{{ __('admin.forms.copies.confirmation') }}</label>
            <textarea id="new-copy-confirmation" name="confirmation_text" rows="4" maxlength="2000">{{ old('confirmation_text') }}</textarea>

            <div class="actions">
                <button type="submit">{{ __('admin.forms.copies.copy_button') }}</button>
            </div>
        </form>
    @endif
</section>
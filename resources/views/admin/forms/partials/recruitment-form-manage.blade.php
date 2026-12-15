@if (str_starts_with($form->key, 'recruitment.form.') && ($embedForm ?? null))
    <section class="panel" aria-labelledby="recruitment-form-manage-heading">
        <h2 id="recruitment-form-manage-heading">{{ __('admin.forms.volunteer.manage_heading') }}</h2>
        <p class="muted">{{ __('admin.forms.volunteer.manage_help') }}</p>
        @if ($embedForm->recruitmentRole)
            <p>
                {{ __('admin.forms.volunteer.role_label') }}
                <strong>{{ $embedForm->recruitmentRole->title }}</strong>
            </p>
        @endif
        @error('recruitment_role_id')
            <p class="alert alert-danger" role="alert">{{ $message }}</p>
        @enderror

        @if ($embedForm->status === 'draft')
            <form method="post" action="{{ route('admin.forms.recruitment.publish', $form->key) }}" class="actions">
                @csrf
                <button type="submit">{{ __('admin.forms.volunteer.publish') }}</button>
            </form>
        @elseif (in_array($embedForm->status, ['live', 'paused'], true))
            <form method="post" action="{{ route('admin.forms.recruitment.pause', $form->key) }}" class="actions">
                @csrf
                <button type="submit">
                    {{ $embedForm->status === 'paused'
                        ? __('admin.forms.volunteer.resume')
                        : __('admin.forms.volunteer.pause') }}
                </button>
            </form>
        @endif
    </section>
@endif

@if ($showCreateVolunteerForm ?? false)
    <section class="panel" aria-labelledby="create-volunteer-form-heading" data-create-volunteer-form>
        <h2 id="create-volunteer-form-heading">{{ __('admin.forms.volunteer.create_heading') }}</h2>
        <p class="muted">{{ __('admin.forms.volunteer.create_help') }}</p>
        @if (($openVolunteerRoles ?? collect())->isEmpty())
            <p>{{ __('admin.forms.volunteer.no_roles') }}</p>
        @else
            <form method="post" action="{{ route('admin.forms.recruitment.store') }}" class="stacked-form">
                @csrf
                <label for="volunteer-form-name">{{ __('admin.forms.volunteer.name') }}</label>
                <input id="volunteer-form-name" name="name" value="{{ old('name') }}" required maxlength="120" @error('name') aria-invalid="true" @enderror>
                @error('name')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror

                <label for="volunteer-form-role">{{ __('admin.forms.volunteer.role') }}</label>
                <select id="volunteer-form-role" name="recruitment_role_id" required @error('recruitment_role_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('admin.forms.volunteer.role_placeholder') }}</option>
                    @foreach ($openVolunteerRoles as $role)
                        <option value="{{ $role->id }}" @selected((string) old('recruitment_role_id') === (string) $role->id)>{{ $role->title }}</option>
                    @endforeach
                </select>
                @error('recruitment_role_id')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror

                <div class="actions">
                    <button type="submit">{{ __('admin.forms.volunteer.create') }}</button>
                </div>
            </form>
        @endif
    </section>
@endif

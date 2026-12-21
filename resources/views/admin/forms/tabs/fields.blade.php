<section class="panel" aria-labelledby="form-fields-heading">
    <h2 id="form-fields-heading">{{ __('admin.forms.tabs.fields') }}</h2>
    <p class="muted">{{ __('admin.forms.show.fields_help') }}</p>
    @include('admin.forms.partials.custom-builder')

    @if (($customRecord ?? null) === null && $fields === [])
        <p class="muted">{{ __('admin.forms.show.fields_empty') }}</p>
    @elseif (($customRecord ?? null) === null)
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.forms.fields.columns.label') }}</th>
                    <th scope="col">{{ __('admin.forms.fields.columns.name') }}</th>
                    <th scope="col">{{ __('admin.forms.fields.columns.required') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fields as $field)
                    <tr>
                        <td>
                            {{ $field->label }}
                            @if ($field->note)
                                <p class="muted">{{ $field->note }}</p>
                            @endif
                        </td>
                        <td><code>{{ $field->name }}</code></td>
                        <td>{{ $field->required ? __('admin.forms.fields.required_yes') : __('admin.forms.fields.required_no') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (($recruitmentRoles ?? collect())->isNotEmpty())
        @include('admin.forms.partials.recruitment-vacancies', ['recruitmentRoles' => $recruitmentRoles])
    @endif
</section>
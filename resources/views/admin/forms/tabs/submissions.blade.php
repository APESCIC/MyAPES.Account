<section class="panel" aria-labelledby="form-submissions-heading">
    <h2 id="form-submissions-heading">{{ __('admin.forms.tabs.submissions') }}</h2>
    <p class="muted">{{ __('admin.forms.show.submissions_help') }}</p>
    <dl class="definition-list">
        <div>
            <dt>{{ __('admin.forms.columns.submissions') }}</dt>
            <dd>
                @if ($submissionsCount !== null)
                    {{ number_format($submissionsCount) }}
                @else
                    {{ __('admin.forms.submissions.not_tracked') }}
                @endif
            </dd>
        </div>
    </dl>
    @if ($form->submissionsUrl)
        <div class="actions">
            <a class="button" href="{{ $form->submissionsUrl }}">{{ __('admin.forms.submissions.open_list') }}</a>
        </div>
    @endif
</section>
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

    @if (($customSubmissions ?? null) !== null)
        <form method="get" action="{{ route('admin.forms.show', ['form' => $form->key, 'tab' => 'submissions']) }}" class="stacked-form">
            <label for="custom-submission-q">{{ __('admin.forms.custom.search') }}</label>
            <input id="custom-submission-q" type="search" name="q" value="{{ $customSubmissionQuery ?? '' }}">
            <button type="submit">{{ __('admin.forms.custom.filter') }}</button>
        </form>
        <div class="actions">
            <a class="button" href="{{ route('admin.forms.custom.export', $form->key) }}">{{ __('admin.forms.custom.export') }}</a>
        </div>
        <table>
            <caption class="visually-hidden">{{ __('admin.forms.tabs.submissions') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.forms.custom.submitted_at') }}</th>
                    <th scope="col">{{ __('admin.forms.custom.label') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customSubmissions as $submission)
                    <tr>
                        <td>{{ $submission->submitted_at?->timezone(config('app.timezone'))->format('j M Y H:i') }}</td>
                        <td>
                            @foreach ($submission->answers as $answer)
                                <div>{{ is_array($answer) ? implode(', ', $answer) : $answer }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">{{ __('admin.forms.submissions.none') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if (($embedSubmissions ?? null) !== null)
        @if (($submissionWebsites ?? collect())->isNotEmpty())
            <form method="get" action="{{ route('admin.forms.show', ['form' => $form->key, 'tab' => 'submissions']) }}" data-embed-website-filter>
                <label for="submission-website">{{ __('admin.forms.submissions.website') }}</label>
                <select id="submission-website" name="website">
                    <option value="">{{ __('admin.forms.submissions.all_websites') }}</option>
                    @foreach ($submissionWebsites as $website)
                        <option value="{{ $website }}" @selected(($submissionWebsite ?? '') === $website)>{{ $website }}</option>
                    @endforeach
                </select>
                <button type="submit">{{ __('admin.forms.submissions.filter') }}</button>
            </form>
        @endif
        <table>
            <caption class="visually-hidden">{{ __('admin.forms.submissions.caption') }}</caption>
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.forms.submissions.subject') }}</th>
                    <th scope="col">{{ __('admin.forms.submissions.website') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($embedSubmissions as $submission)
                    <tr>
                        <td>{{ $submission->subject }}</td>
                        <td>{{ $submission->embed_source_website ?: __('admin.forms.submissions.website_unknown') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2">{{ __('admin.forms.submissions.none') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
</section>
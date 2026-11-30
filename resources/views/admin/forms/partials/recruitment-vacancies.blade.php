<section aria-labelledby="recruitment-vacancies-heading">
    <h3 id="recruitment-vacancies-heading">{{ __('admin.forms.recruitment.heading') }}</h3>
    <p class="muted">{{ __('admin.forms.recruitment.help') }}</p>
    @foreach ($recruitmentRoles as $role)
        <article class="panel">
            <h4>{{ $role->title }}</h4>
            @if ($role->questions->isEmpty())
                <p class="muted">{{ __('admin.forms.recruitment.no_questions') }}</p>
            @else
                <ul>
                    @foreach ($role->questions as $question)
                        <li>
                            {{ $question->label }}
                            @if ($question->required)
                                <span class="muted">({{ __('admin.forms.fields.required_yes') }})</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="actions">
                <a href="{{ route('apes-cic.recruitment.show', $role) }}">{{ __('admin.forms.recruitment.edit_questions') }}</a>
            </div>
        </article>
    @endforeach
</section>
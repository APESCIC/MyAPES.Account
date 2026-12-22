<section class="panel" aria-labelledby="form-embedding-heading">
    <h2 id="form-embedding-heading">{{ __('admin.forms.tabs.embedding') }}</h2>

    @if (! $form->embeddable || ($embedForm ?? null) === null)
        <p>{{ __('admin.forms.embedding.not_yet') }}</p>
    @else
        <p class="muted">{{ __('admin.forms.embedding.intro') }}</p>
        @include('admin.forms.partials.embedding-settings')
        @if (str_starts_with($form->key, 'recruitment.form.') || $form->key === 'custom.contact-us' || str_starts_with($form->key, 'custom.form.'))
            @include('admin.forms.partials.recruitment-embedding-code')
        @else
            @include('admin.forms.partials.embedding-code')
        @endif
        @include('admin.forms.partials.embedding-theme')
        @include('admin.forms.partials.embedding-preview')
    @endif
</section>

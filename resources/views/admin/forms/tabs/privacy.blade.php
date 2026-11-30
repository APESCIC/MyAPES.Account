<section class="panel" aria-labelledby="form-privacy-heading">
    <h2 id="form-privacy-heading">{{ __('admin.forms.tabs.privacy') }}</h2>
    <p class="muted">{{ __('admin.forms.show.privacy_help') }}</p>
    <form method="post" action="{{ route('admin.forms.privacy.update', $form->key) }}" class="stacked-form">
        @csrf
        @method('PUT')
        <label for="consent_text">{{ __('admin.forms.privacy.consent') }}</label>
        <textarea id="consent_text" name="consent_text" rows="4" maxlength="5000">{{ old('consent_text', $privacy['consent_text']) }}</textarea>
        <p class="muted">{{ __('admin.forms.privacy.consent_help') }}</p>

        <label for="privacy_notice_url">{{ __('admin.forms.privacy.notice_link') }}</label>
        <input id="privacy_notice_url" name="privacy_notice_url" type="url" maxlength="500"
            value="{{ old('privacy_notice_url', $privacy['privacy_notice_url']) }}">

        <label for="policy_version">{{ __('admin.forms.privacy.policy_version') }}</label>
        <input id="policy_version" name="policy_version" maxlength="32"
            value="{{ old('policy_version', $privacy['policy_version']) }}">

        <div class="actions">
            <button type="submit">{{ __('admin.forms.privacy.save') }}</button>
        </div>
    </form>
</section>
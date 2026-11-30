<section class="panel" aria-labelledby="form-privacy-heading">
    <h2 id="form-privacy-heading">{{ __('admin.forms.tabs.privacy') }}</h2>
    <p class="muted">{{ __('admin.forms.show.privacy_help') }}</p>
    <dl class="definition-list">
        <div>
            <dt>{{ __('admin.forms.privacy.consent') }}</dt>
            <dd>{{ __('admin.forms.privacy.uses_default') }}</dd>
        </div>
        @if ($privacy['policy_version'])
            <div>
                <dt>{{ __('admin.forms.privacy.policy_version') }}</dt>
                <dd>{{ $privacy['policy_version'] }}</dd>
            </div>
        @endif
        @if ($privacy['privacy_notice_url'])
            <div>
                <dt>{{ __('admin.forms.privacy.notice_link') }}</dt>
                <dd><a href="{{ $privacy['privacy_notice_url'] }}" target="_blank" rel="noopener">{{ $privacy['privacy_notice_url'] }}</a></dd>
            </div>
        @endif
    </dl>
</section>
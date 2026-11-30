<section class="panel" aria-labelledby="form-spam-heading">
    <h2 id="form-spam-heading">{{ __('admin.forms.tabs.spam') }}</h2>
    <p class="muted">{{ __('admin.forms.show.spam_help') }}</p>
    @if ($spam['bot_protection_form'] === null)
        <p class="muted">{{ __('admin.forms.show.spam_not_applicable') }}</p>
    @else
        <dl class="definition-list">
            <div>
                <dt>{{ __('admin.forms.spam.recaptcha_threshold') }}</dt>
                <dd>
                    @if ($spam['threshold'] !== null)
                        {{ number_format($spam['threshold'], 2) }}
                    @else
                        {{ __('admin.forms.spam.not_set') }}
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ __('admin.forms.spam.keys') }}</dt>
                <dd>
                    @if ($spam['integrations_configured'])
                        {{ __('admin.forms.spam.keys_configured') }}
                    @else
                        {{ __('admin.forms.spam.keys_missing') }}
                        <a href="{{ route('admin.settings.show', 'integrations') }}">{{ __('admin.forms.spam.open_integrations') }}</a>
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ __('admin.forms.spam.honeypot') }}</dt>
                <dd>{{ $spam['honeypot_enabled'] ? __('admin.forms.spam.on') : __('admin.forms.spam.off') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.forms.spam.min_fill') }}</dt>
                <dd>
                    @if ($spam['min_fill_enabled'])
                        {{ __('admin.forms.spam.min_fill_on', ['seconds' => $spam['min_fill_seconds']]) }}
                    @else
                        {{ __('admin.forms.spam.off') }}
                    @endif
                </dd>
            </div>
        </dl>
        <p class="muted">{{ __('admin.forms.show.spam_keys_notice') }}</p>
    @endif
</section>
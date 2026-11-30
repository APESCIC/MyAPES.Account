<section class="panel" aria-labelledby="form-spam-heading">
    <h2 id="form-spam-heading">{{ __('admin.forms.tabs.spam') }}</h2>
    <p class="muted">{{ __('admin.forms.show.spam_help') }}</p>
    @if ($spam['bot_protection_form'] === null)
        <p class="muted">{{ __('admin.forms.show.spam_not_applicable') }}</p>
    @else
        <form method="post" action="{{ route('admin.forms.spam.update', $form->key) }}" class="stacked-form">
            @csrf
            @method('PUT')
            @if ($canFormsAdmin ?? false)
                <label for="spam_score_threshold">{{ __('admin.forms.spam.recaptcha_threshold') }}</label>
                <input id="spam_score_threshold" name="spam_score_threshold" type="number" min="0" max="1" step="0.01"
                    value="{{ old('spam_score_threshold', $spam['threshold']) }}">
                <p class="muted">{{ __('admin.forms.spam.threshold_help') }}</p>
            @else
                <p class="muted">{{ __('admin.forms.spam.threshold_admin_only') }}</p>
            @endif

            <label class="inline-check">
                <input type="checkbox" name="honeypot_enabled" value="1" @checked(old('honeypot_enabled', $spam['honeypot_enabled']))>
                {{ __('admin.forms.spam.honeypot') }}
            </label>
            <label class="inline-check">
                <input type="checkbox" name="min_fill_enabled" value="1" @checked(old('min_fill_enabled', $spam['min_fill_enabled']))>
                {{ __('admin.forms.spam.min_fill') }}
            </label>

            <div class="actions">
                <button type="submit">{{ __('admin.forms.spam.save') }}</button>
            </div>
        </form>

        <dl class="definition-list">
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
        </dl>
        <p class="muted">{{ __('admin.forms.show.spam_keys_notice') }}</p>
    @endif
</section>
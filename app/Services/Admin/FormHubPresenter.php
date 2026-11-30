<?php

namespace App\Services\Admin;

use App\Core\BotProtection\BotProtection;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubDetailsRegistry;
use App\Core\Forms\FormHubTab;
use App\Core\Integrations\CoreIntegrations;
use App\Core\Integrations\IntegrationRegistry;
use App\Services\Admin\FormHubSettingsService;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * View model for Admin → Forms show (#991).
 */
final class FormHubPresenter
{
    public function __construct(
        private readonly FormHubDetailsRegistry $details,
        private readonly IntegrationRegistry $integrations,
        private readonly FormHubSettingsService $settings,
    ) {}

    /**
     * @return list<string>
     */
    public function tabsFor(FormDefinition $form): array
    {
        return $form->external ? FormHubTab::EXTERNAL_ONLY : FormHubTab::STANDARD;
    }

    public function resolveTab(FormDefinition $form, ?string $requested): string
    {
        $tabs = $this->tabsFor($form);
        $tab = $requested ?? FormHubTab::OVERVIEW;

        if (! in_array($tab, $tabs, true)) {
            return FormHubTab::OVERVIEW;
        }

        return $tab;
    }

    /**
     * @return array{
     *     threshold: float|null,
     *     honeypot_enabled: bool,
     *     min_fill_enabled: bool,
     *     min_fill_seconds: int,
     *     integrations_configured: bool,
     *     bot_protection_form: string|null,
     * }
     */
    public function spamSettings(FormDefinition $form): array
    {
        $botForm = $this->botProtectionFormKey($form);
        $configured = $botForm !== null
            && $this->integrations->configured(CoreIntegrations::RECAPTCHA);

        $threshold = null;
        if ($botForm !== null) {
            $value = $this->integrations->value(CoreIntegrations::RECAPTCHA, 'threshold_'.$botForm)
                ?? $this->integrations->value(CoreIntegrations::RECAPTCHA, 'threshold_ticket');
            $threshold = is_numeric($value) ? (float) $value : 0.5;
        }

        $embed = $this->embedForm($form);
        $row = $this->settings->row($form->key);
        if ($embed?->spam_score_threshold !== null) {
            $threshold = (float) $embed->spam_score_threshold;
        } elseif ($row?->spam_score_threshold !== null) {
            $threshold = (float) $row->spam_score_threshold;
        }

        $honeypot = $embed?->honeypot_enabled ?? $row?->honeypot_enabled;
        $minFill = $embed?->min_fill_enabled ?? $row?->min_fill_enabled;

        return [
            'threshold' => $threshold,
            'honeypot_enabled' => $honeypot ?? (bool) config('myapes.bot_protection.enabled', true),
            'min_fill_enabled' => $minFill ?? (bool) config('myapes.bot_protection.enabled', true),
            'min_fill_seconds' => (int) config('myapes.bot_protection.min_fill_seconds', 2),
            'integrations_configured' => $configured,
            'bot_protection_form' => $botForm,
        ];
    }

    /**
     * @return array{consent_uses_default: bool, policy_version: string|null, privacy_notice_url: string|null}
     */
    public function privacySettings(FormDefinition $form): array
    {
        $embed = $this->embedForm($form);
        $row = $this->settings->row($form->key);

        return [
            'consent_text' => $embed?->consent_text ?? $row?->consent_text,
            'consent_uses_default' => ($embed?->consent_text ?? $row?->consent_text) === null,
            'policy_version' => $embed?->policy_version ?? $row?->policy_version ?? config('myapes.consent.policy_version'),
            'privacy_notice_url' => $embed?->privacy_notice_url ?? $row?->privacy_notice_url ?? config('myapes.consent.privacy_notice_url'),
        ];
    }

    public function embedFormId(FormDefinition $form): ?int
    {
        if (! str_starts_with($form->key, 'tickets.embed.')) {
            return null;
        }

        $id = (int) substr($form->key, strlen('tickets.embed.'));

        return $id > 0 ? $id : null;
    }

    public function embedForm(FormDefinition $form): ?TicketEmbedForm
    {
        $id = $this->embedFormId($form);

        return $id === null ? null : TicketEmbedForm::query()->find($id);
    }

    /**
     * @return list<FormField>
     */
    public function fields(FormDefinition $form): array
    {
        return $this->details->fields($form->key);
    }

    private function botProtectionFormKey(FormDefinition $form): ?string
    {
        return match ($form->key) {
            'core.register' => BotProtection::REGISTER,
            'tickets.open-a-ticket' => BotProtection::TICKET,
            'recruitment.job-application' => BotProtection::RECRUITMENT,
            default => str_starts_with($form->key, 'tickets.embed.')
                ? BotProtection::TICKET_EMBED
                : null,
        };
    }
}
<?php

namespace App\Services\Admin;

use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubSettings;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Resolves stored per-form hub settings (#994 / #995).
 */
final class FormHubSettingsService
{
    public function status(string $formKey): string
    {
        if (str_starts_with($formKey, 'tickets.embed.')) {
            $embed = $this->embedForm($formKey);

            return $embed?->status ?? FormDefinition::STATUS_LIVE;
        }

        return $this->row($formKey)?->status ?? FormDefinition::STATUS_LIVE;
    }

    public function row(string $formKey): ?FormHubSettings
    {
        return FormHubSettings::query()->find($formKey);
    }

    public function upsert(string $formKey, array $attributes): FormHubSettings
    {
        return FormHubSettings::query()->updateOrCreate(
            ['form_key' => $formKey],
            $attributes,
        );
    }

    public function embedForm(string $formKey): ?TicketEmbedForm
    {
        if (! str_starts_with($formKey, 'tickets.embed.')) {
            return null;
        }
        $id = (int) substr($formKey, strlen('tickets.embed.'));

        return $id > 0 ? TicketEmbedForm::query()->find($id) : null;
    }
}
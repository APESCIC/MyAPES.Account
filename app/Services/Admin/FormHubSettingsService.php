<?php

namespace App\Services\Admin;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormRepository;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormHubSettings;

/**
 * Resolves stored per-form hub settings (#994 / #995).
 */
final class FormHubSettingsService
{
    public function __construct(
        private readonly EmbedFormRepository $forms,
    ) {}

    public function status(string $formKey): string
    {
        $embed = $this->embedForm($formKey);
        if ($embed !== null && isset($embed->status) && is_string($embed->status) && $embed->status !== '') {
            return $embed->status;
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

    public function embedForm(string $formKey): ?EmbeddableForm
    {
        return $this->forms->findByFormKey($formKey);
    }
}

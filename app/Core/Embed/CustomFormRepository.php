<?php

namespace App\Core\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormLocator;
use App\Core\Embed\Contracts\EmbedFormRepository;
use App\Core\Forms\CustomForm;
use Illuminate\Support\Facades\Schema;

/**
 * Hub keys custom.contact-us and custom.form.{id}; public keys cf_*.
 */
final class CustomFormRepository implements EmbedFormLocator, EmbedFormRepository
{
    public function findByFormKey(string $formKey): ?EmbeddableForm
    {
        if (! Schema::hasTable('custom_forms')) {
            return null;
        }

        if ($formKey === 'custom.contact-us') {
            $form = CustomForm::query()->where('is_default', true)->orderBy('id')->first();

            return $form?->isEmbeddable() ? $form : null;
        }

        if (! str_starts_with($formKey, 'custom.form.')) {
            return null;
        }

        $form = CustomForm::query()->find((int) substr($formKey, strlen('custom.form.')));

        return $form?->isEmbeddable() ? $form : null;
    }

    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        if (! str_starts_with($publicKey, 'cf_') || ! Schema::hasTable('custom_forms')) {
            return null;
        }

        $form = CustomForm::query()->where('public_key', $publicKey)->first();

        return $form?->isEmbeddable() ? $form : null;
    }
}

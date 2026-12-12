<?php

namespace App\Core\Embed\Contracts;

/**
 * Resolves a hub form key or public key to an embeddable form.
 *
 * Plugins register implementations. Core never names a plugin model.
 */
interface EmbedFormRepository
{
    public function findByFormKey(string $formKey): ?EmbeddableForm;

    public function findByPublicKey(string $publicKey): ?EmbeddableForm;
}

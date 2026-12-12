<?php

namespace App\Core\Embed\Contracts;

/**
 * Looks up an embeddable form by its public key.
 *
 * Plugins register locators on the composite. Core does not know which plugin owns the form.
 */
interface EmbedFormLocator
{
    public function findByPublicKey(string $publicKey): ?EmbeddableForm;
}

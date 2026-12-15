<?php

namespace App\Core\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormLocator;

/**
 * Tries each plugin locator until one recognises the public key.
 */
final class CompositeEmbedFormLocator implements EmbedFormLocator
{
    /** @var list<EmbedFormLocator> */
    private array $locators = [];

    public function register(EmbedFormLocator $locator): void
    {
        if (in_array($locator, $this->locators, true)) {
            return;
        }

        $this->locators[] = $locator;
    }

    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        foreach ($this->locators as $locator) {
            $form = $locator->findByPublicKey($publicKey);
            if ($form !== null) {
                return $form;
            }
        }

        return null;
    }
}

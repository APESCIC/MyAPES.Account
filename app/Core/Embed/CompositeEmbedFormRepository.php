<?php

namespace App\Core\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormRepository;

/**
 * Tries each plugin repository until one recognises the key.
 */
final class CompositeEmbedFormRepository implements EmbedFormRepository
{
    /** @var list<EmbedFormRepository> */
    private array $repositories = [];

    public function register(EmbedFormRepository $repository): void
    {
        if (in_array($repository, $this->repositories, true)) {
            return;
        }

        $this->repositories[] = $repository;
    }

    public function findByFormKey(string $formKey): ?EmbeddableForm
    {
        foreach ($this->repositories as $repository) {
            $form = $repository->findByFormKey($formKey);
            if ($form !== null) {
                return $form;
            }
        }

        return null;
    }

    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        foreach ($this->repositories as $repository) {
            $form = $repository->findByPublicKey($publicKey);
            if ($form !== null) {
                return $form;
            }
        }

        return null;
    }
}

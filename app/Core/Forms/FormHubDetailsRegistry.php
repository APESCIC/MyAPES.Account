<?php

namespace App\Core\Forms;

/**
 * Resolves {@see FormHubDetailsProvider} instances contributed by Core and plugins.
 */
final class FormHubDetailsRegistry
{
    /** @var list<FormHubDetailsProvider> */
    private array $providers = [];

    public function register(FormHubDetailsProvider $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * @return list<FormField>
     */
    public function fields(string $formKey): array
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($formKey)) {
                return $provider->fields($formKey);
            }
        }

        return [];
    }
}
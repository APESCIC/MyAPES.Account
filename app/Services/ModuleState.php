<?php

namespace App\Services;

use App\Contracts\ModuleRegistry;
use App\Exceptions\ModuleLifecycleException;

class ModuleState
{
    /** @var array<string, bool> */
    private array $enabled = [];

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly ModuleCatalogueProjection $projection,
    ) {}

    public function enabled(
        string $subCoreKey,
        string $moduleKey,
    ): bool {
        $key = $subCoreKey.':'.$moduleKey;

        if (array_key_exists($key, $this->enabled)) {
            return $this->enabled[$key];
        }

        try {
            $instance = $this->registry->instance($subCoreKey, $moduleKey);
        } catch (\InvalidArgumentException) {
            return $this->enabled[$key] = false;
        }

        return $this->enabled[$key] = $instance->isShipped()
            && in_array($key, $this->projection->enabledInstanceKeys(), true);
    }

    public function forget(): void
    {
        $this->enabled = [];
        $this->projection->forgetRequest();
    }

    public function assertEnabled(
        string $subCoreKey,
        string $moduleKey,
    ): void {
        if (! $this->enabled($subCoreKey, $moduleKey)) {
            throw new ModuleLifecycleException('module_unavailable');
        }
    }
}

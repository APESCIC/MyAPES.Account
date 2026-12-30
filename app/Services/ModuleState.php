<?php

namespace App\Services;

use App\Contracts\ModuleRegistry;
use App\Exceptions\ModuleLifecycleException;

class ModuleState
{
    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly ModuleCatalogueProjection $projection,
    ) {}

    public function enabled(
        string $subCoreKey,
        string $moduleKey,
    ): bool {
        try {
            $instance = $this->registry->instance($subCoreKey, $moduleKey);
        } catch (\InvalidArgumentException) {
            return false;
        }

        return $instance->isShipped()
            && in_array(
                $subCoreKey.':'.$moduleKey,
                $this->projection->enabledInstanceKeys(),
                true,
            );
    }

    public function forget(): void
    {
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

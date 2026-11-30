<?php

namespace App\Core\Forms;

use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Extensions\Modules\ModulePackageRegistry;
use App\Core\Extensions\Plugins\PluginEnablement;

/**
 * Forms hub registry (#988). Modules and plugins contribute FormDefinition
 * closures the same way as ManagedListRegistry — Core never imports them.
 */
final class FormRegistry
{
    /** @var array<string, \Closure(): FormDefinition> */
    private array $definitions = [];

    public function __construct(
        private readonly PluginEnablement $enablement,
        private readonly ModulePackageRegistry $modules,
    ) {}

    /**
     * @param  \Closure(): FormDefinition  $definition  resolved lazily so labels translate per request
     */
    public function register(string $key, \Closure $definition): void
    {
        $this->definitions[$key] = $definition;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    public function find(string $key): ?FormDefinition
    {
        $factory = $this->definitions[$key] ?? null;

        if ($factory === null) {
            return null;
        }

        $form = $factory();

        return $this->isVisible($form) ? $form : null;
    }

    /**
     * @return list<FormDefinition>
     */
    public function all(): array
    {
        $forms = [];

        foreach ($this->definitions as $factory) {
            $form = $factory();

            if ($this->isVisible($form)) {
                $forms[] = $form;
            }
        }

        usort($forms, static fn (FormDefinition $a, FormDefinition $b): int => strcasecmp($a->name, $b->name));

        return $forms;
    }

    private function isVisible(FormDefinition $form): bool
    {
        if ($form->ownerPlugin !== null && $form->ownerModule !== null) {
            return $this->enablement->isEnabled($form->ownerModule, $form->ownerPlugin);
        }

        if ($form->ownerPlugin !== null) {
            return ModuleInstallation::query()
                ->where('module_key', $form->ownerPlugin)
                ->where('enabled', true)
                ->exists();
        }

        if ($form->ownerModule !== null) {
            return $this->modules->isEnabled($form->ownerModule);
        }

        return true;
    }
}

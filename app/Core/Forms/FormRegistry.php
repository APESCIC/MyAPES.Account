<?php

namespace App\Core\Forms;

use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Extensions\Modules\ModulePackageRegistry;
use App\Core\Extensions\Plugins\PluginEnablement;
use Illuminate\Support\Facades\Schema;

/**
 * Forms hub registry (#988). Modules and plugins contribute FormDefinition
 * closures the same way as ManagedListRegistry — Core never imports them.
 */
final class FormRegistry
{
    /** @var array<string, \Closure(): FormDefinition> */
    private array $definitions = [];

    /** @var list<\Closure(): list<FormDefinition>> */
    private array $contributors = [];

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

    /**
     * Dynamic forms (for example each ticket embed copy) resolved when listing.
     *
     * @param  \Closure(): list<FormDefinition>  $contributor
     */
    public function contribute(\Closure $contributor): void
    {
        $this->contributors[] = $contributor;
    }

    public function has(string $key): bool
    {
        return $this->find($key) !== null;
    }

    public function find(string $key): ?FormDefinition
    {
        $factory = $this->definitions[$key] ?? null;

        if ($factory !== null) {
            $form = $factory();

            return $this->isVisible($form) ? $this->overlayHub($form) : null;
        }

        foreach ($this->resolvedContributions() as $form) {
            if ($form->key === $key) {
                return $this->overlayHub($form);
            }
        }

        return null;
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
                $forms[] = $this->overlayHub($form);
            }
        }

        foreach ($this->resolvedContributions() as $form) {
            $forms[] = $this->overlayHub($form);
        }

        usort($forms, static fn (FormDefinition $a, FormDefinition $b): int => strcasecmp($a->name, $b->name));

        return $forms;
    }

    /**
     * @return list<FormDefinition>
     */
    private function resolvedContributions(): array
    {
        $forms = [];

        foreach ($this->contributors as $contributor) {
            foreach ($contributor() as $form) {
                if ($this->isVisible($form)) {
                    $forms[] = $form;
                }
            }
        }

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

    private function overlayHub(FormDefinition $form): FormDefinition
    {
        if (! Schema::hasTable('form_hub_settings')) {
            return $form;
        }

        if (! Schema::hasColumn('form_hub_settings', 'is_default')) {
            return $form;
        }

        $row = FormHubSettings::query()->find($form->key);
        $isDefault = $form->isDefault || (bool) ($row?->is_default);
        $status = $form->status;

        if (in_array($form->key, ['tickets.open-a-ticket', 'core.bookings', 'custom.contact-us'], true)
            && is_string($row?->status)
            && in_array($row->status, [FormDefinition::STATUS_LIVE, FormDefinition::STATUS_PAUSED, FormDefinition::STATUS_DRAFT], true)
        ) {
            $status = $row->status;
        }

        if ($isDefault === $form->isDefault && $status === $form->status) {
            return $form;
        }

        return new FormDefinition(
            key: $form->key,
            name: $form->name,
            type: $form->type,
            ownerModule: $form->ownerModule,
            ownerPlugin: $form->ownerPlugin,
            publicUrl: $form->publicUrl,
            status: $status,
            submissionsUrl: $form->submissionsUrl,
            embeddable: $form->embeddable,
            external: $form->external,
            submissionsCount: $form->submissionsCount,
            isDefault: $isDefault,
        );
    }
}

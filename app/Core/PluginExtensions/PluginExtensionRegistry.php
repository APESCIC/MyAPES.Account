<?php

namespace App\Core\PluginExtensions;

use App\Core\Extensions\Plugins\PluginEnablement;
use InvalidArgumentException;

/**
 * Registry of plugin-hosted Extensions (ADR 0002 / #1092).
 *
 * Extensions whose host plugin is disabled everywhere are hidden.
 */
final class PluginExtensionRegistry
{
    /** @var array<string, PluginExtensionDefinition> */
    private array $extensions = [];

    public function __construct(
        private readonly PluginEnablement $pluginEnablement,
    ) {}

    public function register(PluginExtensionDefinition ...$extensions): void
    {
        foreach ($extensions as $extension) {
            $this->extensions[$extension->key] = $extension;
        }
    }

    /**
     * @return array<string, PluginExtensionDefinition>
     */
    public function all(): array
    {
        return $this->extensions;
    }

    public function has(string $key): bool
    {
        return isset($this->extensions[$key]);
    }

    public function get(string $key): PluginExtensionDefinition
    {
        return $this->extensions[$key]
            ?? throw new InvalidArgumentException(sprintf('Unknown extension %s.', $key));
    }

    /**
     * @return list<PluginExtensionDefinition>
     */
    public function forHost(string $pluginSlug): array
    {
        return array_values(array_filter(
            $this->extensions,
            static fn (PluginExtensionDefinition $extension): bool => $extension->hostPlugin === $pluginSlug,
        ));
    }

    /**
     * Extensions whose host plugin is enabled on at least one module.
     *
     * @return list<PluginExtensionDefinition>
     */
    public function visible(): array
    {
        return array_values(array_filter(
            $this->extensions,
            fn (PluginExtensionDefinition $extension): bool => $this->hostEnabledSomewhere($extension->hostPlugin),
        ));
    }

    /**
     * @return list<PluginExtensionDefinition>
     */
    public function visibleForHost(string $pluginSlug): array
    {
        if (! $this->hostEnabledSomewhere($pluginSlug)) {
            return [];
        }

        return $this->forHost($pluginSlug);
    }

    public function hostEnabledSomewhere(string $pluginSlug): bool
    {
        foreach ($this->pluginEnablement->enabledInstanceKeys() as $instanceKey) {
            $parts = explode(':', $instanceKey, 2);
            if (($parts[1] ?? null) === $pluginSlug) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Core\PluginExtensions;

/**
 * A feature hosted by exactly one plugin (ADR 0002 / #1092).
 */
final class PluginExtensionDefinition
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $hostPlugin,
        public readonly string $version = '0.0.0',
        public readonly bool $shipped = false,
        public readonly ?string $description = null,
        public readonly ?string $notShippedUntil = null,
    ) {}
}

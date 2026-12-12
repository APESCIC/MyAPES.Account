<?php

namespace Plugins\Recruitment\PluginExtensions;

use App\Core\PluginExtensions\PluginExtensionDefinition;

/**
 * Test/catalogue fixture Extension hosted by Recruitment (#1092).
 *
 * Hidden whenever Recruitment is disabled everywhere.
 */
final class CatalogueFixtureExtension
{
    public const KEY = 'recruitment.catalogue-fixture';

    public static function definition(): PluginExtensionDefinition
    {
        return new PluginExtensionDefinition(
            key: self::KEY,
            name: 'Catalogue fixture',
            hostPlugin: 'recruitment',
            version: '0.89.0',
            shipped: true,
            description: 'Fixture extension used to prove host-plugin enablement hiding.',
        );
    }
}

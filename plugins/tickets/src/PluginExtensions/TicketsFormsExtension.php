<?php

namespace Plugins\Tickets\PluginExtensions;

use App\Core\PluginExtensions\PluginExtensionDefinition;

/**
 * Tickets forms Extension — contributes FormDefinitions via FormRegistry.
 */
final class TicketsFormsExtension
{
    public const KEY = 'tickets.forms';

    public static function definition(): PluginExtensionDefinition
    {
        return new PluginExtensionDefinition(
            key: self::KEY,
            name: 'Forms',
            hostPlugin: 'tickets',
            version: '0.90.0',
            shipped: true,
            description: 'Contributes Tickets FormDefinitions via FormRegistry.',
            kind: PluginExtensionDefinition::KIND_FORM_SET,
        );
    }
}

<?php

namespace Plugins\Recruitment\PluginExtensions;

use App\Core\PluginExtensions\PluginExtensionDefinition;

/**
 * Recruitment forms Extension — contributes FormDefinitions via FormRegistry.
 */
final class RecruitmentFormsExtension
{
    public const KEY = 'recruitment.forms';

    public static function definition(): PluginExtensionDefinition
    {
        return new PluginExtensionDefinition(
            key: self::KEY,
            name: 'Forms',
            hostPlugin: 'recruitment',
            version: '0.90.0',
            shipped: true,
            description: 'Contributes Recruitment FormDefinitions via FormRegistry.',
            notShippedUntil: null,
            kind: PluginExtensionDefinition::KIND_FORM_SET,
        );
    }
}

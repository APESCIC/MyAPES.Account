<?php

namespace Plugins\Recruitment\PluginExtensions;

use App\Core\PluginExtensions\PluginExtensionDefinition;

/**
 * Planned Recruitment forms builder Extension (ships in v0.90.0).
 *
 * Registered in v0.89.0 so catalogues and plugin detail can list it as not shipped.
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
            version: '0.0.0',
            shipped: false,
            description: 'Per-plugin form builder for Recruitment. Not shipped until v0.90.0.',
            notShippedUntil: 'v0.90.0',
        );
    }
}

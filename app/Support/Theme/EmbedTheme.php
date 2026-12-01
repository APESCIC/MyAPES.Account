<?php

namespace App\Support\Theme;

/**
 * Themes offered inside an embedded form (#1007).
 *
 * Jungle stays in the workspace registry until that skin is ready for public
 * embeds. Match device follows the visitor's light or dark setting.
 */
final class EmbedTheme
{
    public const DEFAULT_SKIN = 'glassy';

    public const MODE_LIGHT = 'light';

    public const MODE_DARK = 'dark';

    public const MODE_MATCH = 'match';

    public const DEFAULT_MODE = self::MODE_MATCH;

    /**
     * @return array<string, array{label: string, css: string}>
     */
    public static function skins(): array
    {
        $offered = config('themes.embed_skins', [self::DEFAULT_SKIN]);
        if (! is_array($offered)) {
            $offered = [self::DEFAULT_SKIN];
        }

        return array_intersect_key(ThemeRegistry::skins(), array_flip($offered));
    }

    /**
     * @return list<string>
     */
    public static function modes(): array
    {
        return [self::MODE_LIGHT, self::MODE_DARK, self::MODE_MATCH];
    }

    public static function hasSkin(string $skin): bool
    {
        return array_key_exists($skin, self::skins());
    }

    public static function hasMode(string $mode): bool
    {
        return in_array($mode, self::modes(), true);
    }

    public static function labelForMode(string $mode): string
    {
        return match ($mode) {
            self::MODE_LIGHT => __('admin.forms.embedding.theme_light'),
            self::MODE_DARK => __('admin.forms.embedding.theme_dark'),
            self::MODE_MATCH => __('admin.forms.embedding.theme_match'),
            default => $mode,
        };
    }
}

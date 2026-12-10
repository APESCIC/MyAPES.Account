<?php

namespace App\Support\Theme;

use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Named workspace skins (Glassy, Jungle) and light/dark modes from config/themes.php (#975).
 */
final class ThemeRegistry
{
    /**
     * @return array<string, array{label: string, css: string}>
     */
    public static function skins(): array
    {
        /** @var array<string, array{label: string, css: string}> $skins */
        $skins = config('themes.skins', []);

        return $skins;
    }

    public static function hasSkin(string $skin): bool
    {
        return array_key_exists($skin, self::skins());
    }

    public static function label(string $skin): string
    {
        self::assertSkin($skin);

        return self::skins()[$skin]['label'];
    }

    public static function defaultSkin(): string
    {
        return (string) config('themes.default_skin', 'glassy');
    }

    public static function defaultMode(): string
    {
        return (string) config('themes.default_mode', 'system');
    }

    /**
     * @return list<string>
     */
    public static function modes(): array
    {
        /** @var list<string> $modes */
        $modes = config('themes.modes', ['light', 'dark', 'system']);

        return $modes;
    }

    public static function normaliseMode(?string $mode): string
    {
        $mode = (string) $mode;

        if (in_array($mode, self::modes(), true)) {
            return $mode;
        }

        return self::defaultMode();
    }

    public static function resolvedMode(string $mode, ?Request $request = null): string
    {
        if ($mode !== 'system') {
            return self::normaliseMode($mode) === 'dark' ? 'dark' : 'light';
        }

        $request ??= request();

        return self::requestPrefersDark($request) ? 'dark' : 'light';
    }

    public static function requestPrefersDark(Request $request): bool
    {
        $preference = strtolower((string) $request->header('Sec-CH-Prefers-Color-Scheme', ''));

        return $preference === 'dark';
    }

    public static function assertSkin(string $skin): void
    {
        if (! self::hasSkin($skin)) {
            throw new InvalidArgumentException("Unknown theme skin [{$skin}].");
        }
    }

    public static function assertMode(string $mode): void
    {
        if (! in_array($mode, self::modes(), true)) {
            throw new InvalidArgumentException("Unknown theme mode [{$mode}].");
        }
    }
}
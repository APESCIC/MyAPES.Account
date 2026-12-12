<?php

namespace App\Support\Navigation;

/**
 * Documented chrome cuts for mobile, tablet and desktop (#1061 / v0.88.0).
 *
 * CSS in resources/css/workspace.css and docs/design/workspace-shell.md use the
 * same rem and pixel values. There is no third menu cut: the existing 40rem
 * search-label rule is label density only.
 */
final class WorkspaceBreakpoints
{
    public const CHROME_MOBILE = 'mobile';

    public const CHROME_TABLET = 'tablet';

    public const CHROME_DESKTOP = 'desktop';

    /** Mobile: below 48rem / 768 px. */
    public const TABLET_MIN_PX = 768;

    /** Tablet: 48rem up to but not including 64rem / 1024 px. */
    public const DESKTOP_MIN_PX = 1024;

    public const TABLET_MIN_REM = '48rem';

    public const DESKTOP_MIN_REM = '64rem';

    /**
     * Which signed-in chrome a CSS viewport width selects.
     *
     * @param  int  $widthPx  CSS viewport width in CSS pixels (not device pixels).
     */
    public static function chromeFor(int $widthPx): string
    {
        if ($widthPx < self::TABLET_MIN_PX) {
            return self::CHROME_MOBILE;
        }

        if ($widthPx < self::DESKTOP_MIN_PX) {
            return self::CHROME_TABLET;
        }

        return self::CHROME_DESKTOP;
    }

    public static function isMobile(int $widthPx): bool
    {
        return self::chromeFor($widthPx) === self::CHROME_MOBILE;
    }

    public static function isTablet(int $widthPx): bool
    {
        return self::chromeFor($widthPx) === self::CHROME_TABLET;
    }

    public static function isDesktop(int $widthPx): bool
    {
        return self::chromeFor($widthPx) === self::CHROME_DESKTOP;
    }
}

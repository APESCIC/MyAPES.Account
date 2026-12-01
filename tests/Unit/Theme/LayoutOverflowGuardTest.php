<?php

namespace Tests\Unit\Theme;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Measurable layout guards for #1085 / #1088 — agents must not run Playwright
 * for Herd preview; these PHPUnit checks fail when overflow or caps regress.
 */
class LayoutOverflowGuardTest extends TestCase
{
    public function test_panels_and_tables_do_not_force_horizontal_scroll_containers(): void
    {
        $appCss = (string) file_get_contents(base_path('resources/css/app.css'));

        $this->assertDoesNotMatchRegularExpression(
            '/\.panel\s*\{[^}]*overflow-x:\s*auto/s',
            $appCss,
            '.panel must not use overflow-x: auto (#1085).',
        );

        $this->assertDoesNotMatchRegularExpression(
            '/^table\s*\{[^}]*min-width:\s*40rem/m',
            $appCss,
            'tables must not set min-width: 40rem (#1085).',
        );

        $this->assertStringContainsString(
            'overflow-x: visible',
            $appCss,
            'Expected overflow-x: visible on panels or table wraps (#1085).',
        );

        $this->assertStringContainsString(
            '.clients-directory-tabs { display: flex; flex-wrap: wrap;',
            $appCss,
            'Clients directory tabs must wrap instead of scrolling (#1085).',
        );
    }

    public function test_content_uses_full_width_gutters_without_panel_cap(): void
    {
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));

        $this->assertStringContainsString('--container-panel: none;', $workspaceCss);
        $this->assertStringContainsString('--sg-content-gutter: 1rem;', $workspaceCss);
        $this->assertStringContainsString('--sg-content-gutter: 1.5rem;', $workspaceCss);
        $this->assertStringContainsString('max-width: none;', $workspaceCss);
        $this->assertStringNotContainsString('--container-panel: 70rem;', $workspaceCss);
    }

    public function test_notification_flyout_is_opaque_and_uses_correct_edge_token(): void
    {
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));

        $this->assertDoesNotMatchRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*--color-sg-edge/s',
            $workspaceCss,
            'Notification flyout must not use the misspelt --color-sg-edge token (#1083).',
        );

        $this->assertMatchesRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*border:\s*1px solid var\(--sg-edge/s',
            $workspaceCss,
        );

        $this->assertMatchesRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*background:\s*var\(--color-sg-white/s',
            $workspaceCss,
            'Notification flyout must use an opaque surface (#1083).',
        );

        $this->assertStringContainsString('width: min(22rem, calc(100vw - 1rem));', $workspaceCss);
    }

    public function test_member_menu_allows_calm_and_sign_out_without_tight_inner_scroll(): void
    {
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));

        $this->assertMatchesRegularExpression(
            '/\.sg-user-menu__panel\s*\{[^}]*max-height:\s*min\(90vh,\s*40rem\)/s',
            $workspaceCss,
            'Member menu max-height must leave room for Calm and Sign out (#1085).',
        );
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function layoutViewportProvider(): array
    {
        return [
            'mobile-390' => [390],
            'desktop-1280' => [1280],
            'wide-1920' => [1920],
        ];
    }

    #[DataProvider('layoutViewportProvider')]
    public function test_layout_matrix_viewports_are_covered_by_css_breakpoints(int $width): void
    {
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));
        $appCss = (string) file_get_contents(base_path('resources/css/app.css'));

        $this->assertNotSame('', $workspaceCss);
        $this->assertNotSame('', $appCss);

        if ($width < 1280) {
            $this->assertStringContainsString('--sg-content-gutter: 1rem;', $workspaceCss);
        } else {
            $this->assertStringContainsString('@media (min-width: 80rem)', $workspaceCss);
            $this->assertStringContainsString('--sg-content-gutter: 1.5rem;', $workspaceCss);
        }

        if ($width <= 640) {
            $this->assertStringContainsString('@media (max-width: 40rem)', $appCss);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function representativePageProvider(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'clients' => ['clients.index'],
            'tickets' => ['shelter.tickets.index'],
            'audit-log' => ['admin.security.audit-log'],
            'settings' => ['admin.settings.show'],
            'account' => ['account.show'],
        ];
    }

    #[DataProvider('representativePageProvider')]
    public function test_representative_routes_exist_for_layout_matrix(string $routeName): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has($routeName),
            "Route [{$routeName}] must exist for the #1088 layout matrix.",
        );
    }
}

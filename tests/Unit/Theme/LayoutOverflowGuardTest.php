<?php

namespace Tests\Unit\Theme;

use Illuminate\Support\Facades\Route;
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

        $this->assertMatchesRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*top:\s*anchor\(bottom\)/s',
            $workspaceCss,
            'Notification flyout must keep top: anchor(bottom) (#1132).',
        );

        $this->assertMatchesRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*right:\s*anchor\(right\)/s',
            $workspaceCss,
            'Notification flyout must keep right: anchor(right) (#1132).',
        );

        $this->assertDoesNotMatchRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*top:\s*anchor\(bottom\)[^}]*inset:\s*unset/s',
            $workspaceCss,
            'inset: unset after anchored offsets resets the flyout under the bell (#1132).',
        );

        $this->assertMatchesRegularExpression(
            '/\.sg-notification-flyout\s*\{[^}]*position-try-fallbacks:/s',
            $workspaceCss,
            'Notification flyout must declare position-try-fallbacks (#1132).',
        );
    }

    public function test_member_menu_allows_calm_and_sign_out_without_tight_inner_scroll(): void
    {
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));

        $this->assertMatchesRegularExpression(
            '/\.sg-user-menu__panel\s*\{[^}]*max-height:\s*min\(90vh,\s*40rem\)/s',
            $workspaceCss,
            'Member menu max-height must leave room for Calm and Sign out (#1085).',
        );

        $this->assertMatchesRegularExpression(
            '/\.sg-user-menu__panel\s*\{[^}]*width:\s*min\(18rem,\s*calc\(100vw\s*-\s*1rem\)\)/s',
            $workspaceCss,
            'User menu panel width must use 100vw, not a bare percentage of the avatar wrapper (#1133).',
        );

        $this->assertDoesNotMatchRegularExpression(
            '/\.sg-user-menu__panel\s*\{[^}]*width:\s*min\(18rem,\s*calc\(100%\s*-\s*1rem\)\)/s',
            $workspaceCss,
            'User menu panel must not use calc(100% - 1rem); that collapses to ~27px (#1133).',
        );
    }

    public function test_guest_layout_has_no_footer_theme_switcher_markup(): void
    {
        $layout = (string) file_get_contents(base_path('resources/views/layouts/app.blade.php'));

        $this->assertStringNotContainsString(
            'theme-switcher--footer',
            $layout,
            'Guest layout must not render a footer theme switcher (#1130).',
        );
        $this->assertStringNotContainsString(
            'site-footer__critter',
            $layout,
            'Guest layout must not render the footer Spike (#1130).',
        );
        $this->assertStringContainsString(
            "localStorage.removeItem('myapes-appearance')",
            $layout,
            'Guest boot script must clear leftover appearance storage (#1131).',
        );
        $this->assertStringNotContainsString(
            'localStorage.getItem(appearanceKey)',
            $layout,
            'Guest boot script must not apply localStorage theme choices (#1131).',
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
            $this->assertMatchesRegularExpression(
                '/@media \(min-width: 80rem\)\s*\{[^}]*\[data-recruitment-embed\]\s*\{[^}]*--sg-content-gutter:\s*1\.5rem/s',
                $workspaceCss,
                'Recruitment embeds must use the 24px gutter from 1280px (#1105).',
            );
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
            Route::has($routeName),
            "Route [{$routeName}] must exist for the #1088 layout matrix.",
        );
    }

    public function test_plugin_form_surfaces_stay_full_width_without_nested_scroll(): void
    {
        $appCss = (string) file_get_contents(base_path('resources/css/app.css'));
        $workspaceCss = (string) file_get_contents(base_path('resources/css/workspace.css'));

        $this->assertMatchesRegularExpression(
            '/\[data-forms-hub\],\s*\[data-forms-hub\] \.panel,\s*\[data-forms-hub\] table,\s*\[data-create-volunteer-form\]\s*\{[^}]*max-width:\s*none;[^}]*overflow:\s*visible/s',
            $appCss,
            'Plugin form lists must not cap width or scroll inside the card (#1105).',
        );

        $this->assertMatchesRegularExpression(
            '/\[data-recruitment-embed\]\.sg-embed-ticket,\s*\[data-recruitment-embed\] \.sg-embed-ticket__main\s*\{[^}]*max-width:\s*none;[^}]*overflow:\s*visible/s',
            $appCss,
            'Recruitment embeds must not keep the 40rem ticket cap (#1105).',
        );

        $this->assertMatchesRegularExpression(
            '/\[data-recruitment-embed\] \.sg-content\s*\{[^}]*padding:\s*1rem var\(--sg-content-gutter,\s*1rem\);[^}]*overflow:\s*visible/s',
            $appCss,
            'Recruitment embeds must use the content gutter and must not scroll inside (#1105).',
        );

        $this->assertStringContainsString('[data-recruitment-embed]', $workspaceCss);
        $this->assertStringContainsString('[data-live-chat-embed]', $workspaceCss);
        $this->assertMatchesRegularExpression(
            '/\[data-live-chat-embed\] \.live-chat-panel\s*\{[^}]*max-width:\s*none;[^}]*overflow:\s*visible/s',
            $appCss,
            'Live chat embeds must stay full width without an inner scrollbar (#1168).',
        );

        $blades = [
            'resources/views/admin/plugins/forms.blade.php',
            'resources/views/admin/forms/partials/create-volunteer-form.blade.php',
            'resources/views/admin/forms/partials/recruitment-form-manage.blade.php',
            'plugins/recruitment/resources/views/components/embed/layout.blade.php',
            'plugins/recruitment/resources/views/embed/form.blade.php',
            'plugins/recruitment/resources/views/embed/success.blade.php',
            'plugins/recruitment/resources/views/embed/denied.blade.php',
            'plugins/recruitment/resources/views/embed/inactive.blade.php',
            'plugins/recruitment/resources/views/embed/preview-received.blade.php',
            'plugins/recruitment/resources/views/public/show.blade.php',
        ];

        foreach ($blades as $blade) {
            $html = (string) file_get_contents(base_path($blade));

            $this->assertDoesNotMatchRegularExpression(
                '/overflow(?:-x|-y)?:\s*(auto|scroll)/i',
                $html,
                "{$blade} must not add an inner scrollbar (#1105).",
            );
            $this->assertDoesNotMatchRegularExpression(
                '/max-width:\s*(40rem|70rem|48rem|28rem)/i',
                $html,
                "{$blade} must not cap content width (#1105).",
            );
        }

        $pluginForms = (string) file_get_contents(base_path('resources/views/admin/plugins/forms.blade.php'));
        $this->assertStringContainsString("@extends('layouts.app')", $pluginForms);
        $this->assertStringContainsString('data-forms-hub', $pluginForms);
        $this->assertStringContainsString('class="panel"', $pluginForms);

        $embedLayout = (string) file_get_contents(base_path('plugins/recruitment/resources/views/components/embed/layout.blade.php'));
        $this->assertStringContainsString('data-recruitment-embed', $embedLayout);
        $this->assertStringContainsString('sg-embed-ticket__main sg-content', $embedLayout);

        $embedForm = (string) file_get_contents(base_path('plugins/recruitment/resources/views/embed/form.blade.php'));
        $this->assertStringContainsString('class="stacked-form"', $embedForm);
        $this->assertStringContainsString('class="muted"', $embedForm);

        $publicApply = (string) file_get_contents(base_path('plugins/recruitment/resources/views/public/show.blade.php'));
        $this->assertStringContainsString('class="stacked-form"', $publicApply);
    }
}

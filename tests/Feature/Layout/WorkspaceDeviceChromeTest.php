<?php

namespace Tests\Feature\Layout;

use App\Core\Accounts\User;
use App\Support\Navigation\WorkspaceBreakpoints;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Device chrome contract for v0.88.0 (#1065): PHP breakpoints and HTML landmarks
 * so a tablet cannot silently get the phone menu (and vice versa).
 */
class WorkspaceDeviceChromeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function chromeWidths(): array
    {
        return [
            'phone 375' => [375, WorkspaceBreakpoints::CHROME_MOBILE],
            'phone 390' => [390, WorkspaceBreakpoints::CHROME_MOBILE],
            'tablet 768' => [768, WorkspaceBreakpoints::CHROME_TABLET],
            'tablet 1023' => [1023, WorkspaceBreakpoints::CHROME_TABLET],
            'desktop 1024' => [1024, WorkspaceBreakpoints::CHROME_DESKTOP],
            'desktop 1280' => [1280, WorkspaceBreakpoints::CHROME_DESKTOP],
        ];
    }

    #[DataProvider('chromeWidths')]
    public function test_chrome_for_width_matches_documented_cut(int $widthPx, string $expected): void
    {
        $this->assertSame($expected, WorkspaceBreakpoints::chromeFor($widthPx));
    }

    public function test_signed_in_dashboard_exposes_all_three_chrome_landmarks(): void
    {
        $html = $this->actingAs(User::factory()->protectedRole('staff')->create())
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-workspace-mobile-tabs', $html);
        $this->assertStringContainsString('data-workspace-chrome="mobile"', $html);
        $this->assertStringContainsString('data-workspace-tablet-rail', $html);
        $this->assertStringContainsString('data-workspace-chrome="tablet"', $html);
        $this->assertStringContainsString('data-workspace-chrome="desktop"', $html);
        $this->assertStringContainsString('data-workspace-app-nav', $html);
        $this->assertStringContainsString('data-workspace-signed-in', $html);
    }

    public function test_guest_home_does_not_render_signed_in_device_chrome(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-workspace-mobile-tabs', $html);
        $this->assertStringNotContainsString('data-workspace-tablet-rail', $html);
        $this->assertStringNotContainsString('data-workspace-signed-in', $html);
    }

    public function test_workspace_css_hides_phone_tabs_in_the_tablet_band(): void
    {
        $css = file_get_contents(resource_path('css/workspace.css'));
        $this->assertNotFalse($css);
        $css = str_replace(["\r\n", "\r"], "\n", $css);

        $this->assertStringContainsString('@media (max-width: 47.99rem)', $css);
        $this->assertStringContainsString('@media (min-width: 48rem) and (max-width: 63.99rem)', $css);

        $phoneBlock = $this->cssMediaBlock($css, '@media (max-width: 47.99rem)');
        $this->assertStringContainsString('.sg-mobile-tabs', $phoneBlock);
        $this->assertStringContainsString('display: flex', $phoneBlock);

        $tabletBlock = $this->cssMediaBlock($css, '@media (min-width: 48rem) and (max-width: 63.99rem)');
        $this->assertStringContainsString('.sg-tablet-rail', $tabletBlock);
        $this->assertStringNotContainsString(
            '.sg-mobile-tabs',
            $tabletBlock,
            'A regression where tablet still gets the phone tab bar must fail CI.',
        );

        $desktopHide = $this->cssMediaBlock(
            $css,
            '@media (min-width: 64rem)',
            'Desktop (#1064): mega top bar only',
        );
        $this->assertStringContainsString('.sg-mobile-tabs', $desktopHide);
        $this->assertStringContainsString('display: none !important', $desktopHide);
    }

    private function cssMediaBlock(string $css, string $query, ?string $containing = null): string
    {
        $offset = 0;

        while (($start = strpos($css, $query, $offset)) !== false) {
            $brace = strpos($css, '{', $start);
            $this->assertNotFalse($brace, 'Media query is missing an opening brace: '.$query);

            $depth = 0;
            $end = $brace;
            $length = strlen($css);

            for ($i = $brace; $i < $length; $i++) {
                $char = $css[$i];
                if ($char === '{') {
                    $depth++;
                } elseif ($char === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $end = $i;
                        break;
                    }
                }
            }

            $block = substr($css, $start, $end - $start + 1);
            if ($containing === null || str_contains($block, $containing)) {
                return $block;
            }

            $offset = $end + 1;
        }

        $this->fail('Could not find media query block for '.$query.($containing ? ' containing '.$containing : ''));
    }
}

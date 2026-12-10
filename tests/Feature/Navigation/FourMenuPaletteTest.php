<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\User;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Command palette sections follow the four top menus (#1057).
 */
class FourMenuPaletteTest extends TestCase
{
    use RefreshDatabase;

    public function test_palette_sections_match_visible_top_menus(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();
        $commands = $this->paletteFor($admin, 'dashboard');

        $navSections = collect($commands)
            ->filter(static fn (array $command): bool => str_starts_with($command['id'], 'top:'))
            ->pluck('section')
            ->unique()
            ->values();

        foreach ($navSections as $section) {
            $this->assertTrue(
                str_starts_with($section, 'APES CIC')
                || str_starts_with($section, 'APES Shelter and Rescue')
                || str_starts_with($section, 'APES Pet Care')
                || str_starts_with($section, 'My Account'),
                "Unexpected palette section: {$section}",
            );
            $this->assertStringNotContainsStringIgnoringCase('panel', $section);
        }

        $this->assertTrue($navSections->contains(fn (string $s) => str_starts_with($s, 'My Account')));
        $ids = array_column($commands, 'id');
        $this->assertNotContains('action:switch.admin', $ids);
        $this->assertNotContains('action:switch.staff', $ids);
    }

    public function test_palette_rows_are_reachable(): void
    {
        foreach (['service-user', 'staff', 'administrator'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            foreach ($this->paletteFor($user, 'dashboard') as $command) {
                if (str_starts_with($command['id'], 'action:')) {
                    continue;
                }
                $url = strtok($command['url'], '#');
                $response = $this->actingAs($user)->get($url);
                $this->assertFalse($response->isForbidden(), "{$persona} 403 on {$command['id']}");
                $this->assertFalse($response->isNotFound(), "{$persona} 404 on {$command['id']}");
            }
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function paletteFor(User $user, string $routeName): array
    {
        $request = Request::create(route($routeName));
        $request->setLaravelSession(app('session.store'));
        $route = app('router')->getRoutes()->match($request);
        $route->bind($request);
        $request->setRouteResolver(static fn () => $route);
        $this->app->instance('request', $request);
        $this->actingAs($user);

        return app(WorkspaceNavigation::class)->forRequest($user, $request)->paletteCommands();
    }
}

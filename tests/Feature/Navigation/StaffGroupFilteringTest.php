<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\User;
use App\Support\Navigation\NavItem;
use App\Support\Navigation\WorkspaceMenu;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Organisation Staff groups are permission-filtered and omit 403/404 destinations (#1053).
 */
class StaffGroupFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_groups_sit_after_for_you_and_omit_when_empty_for_public(): void
    {
        $public = User::factory()->protectedRole('service-user')->create();
        $cic = $this->moduleMenu($public, 'module.apes-cic');
        $this->assertSame(['for_you'], array_map(static fn ($group) => $group->key, $cic->groups));

        $staff = User::factory()->protectedRole('staff')->create();
        $staffCic = $this->moduleMenu($staff, 'module.apes-cic');
        $this->assertSame(
            ['for_you', 'staff'],
            array_map(static fn ($group) => $group->key, $staffCic->groups),
        );
    }

    public function test_shown_staff_group_links_never_403_or_404(): void
    {
        foreach (['student', 'volunteer', 'staff', 'administrator'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $menu = $this->menuFor($user, 'dashboard');

            foreach ($menu->topItems as $top) {
                if (! str_starts_with($top->key, 'module.')) {
                    continue;
                }
                foreach ($top->groups as $group) {
                    if ($group->key !== 'staff') {
                        continue;
                    }
                    foreach ($group->items as $item) {
                        $url = strtok($item->url, '#');
                        $response = $this->actingAs($user)->get($url);
                        $this->assertFalse($response->isForbidden(), "{$persona} 403 on {$item->key}");
                        $this->assertFalse($response->isNotFound(), "{$persona} 404 on {$item->key}");
                        $this->assertTrue($response->isSuccessful(), "{$persona} failed on {$item->key}");
                    }
                }
            }
        }
    }

    public function test_report_a_problem_is_reachable_when_shown_in_my_account(): void
    {
        foreach (['student', 'volunteer', 'staff'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $menu = $this->menuFor($user, 'dashboard');
            $report = collect($menu->topItems)
                ->first(static fn ($top) => $top->key === 'account.my')
                ?->items();
            $item = collect($report ?? [])->first(
                static fn (NavItem $nav): bool => $nav->key === 'account.staff.report-problem',
            );
            if ($item === null) {
                continue;
            }
            $this->actingAs($user)->get($item->url)->assertOk();
        }

        $admin = User::factory()->protectedRole('administrator')->create();
        $adminItems = collect($this->menuFor($admin, 'dashboard')->topItems)
            ->first(static fn ($top) => $top->key === 'account.my')
            ->items();
        $this->assertNull(
            collect($adminItems)->first(static fn (NavItem $nav): bool => $nav->key === 'account.staff.report-problem'),
        );
    }

    private function moduleMenu(User $user, string $key)
    {
        return collect($this->menuFor($user, 'dashboard')->topItems)
            ->first(static fn ($top) => $top->key === $key);
    }

    private function menuFor(User $user, string $routeName): WorkspaceMenu
    {
        $request = Request::create(route($routeName));
        $request->setLaravelSession(app('session.store'));
        $route = app('router')->getRoutes()->match($request);
        $route->bind($request);
        $request->setRouteResolver(static fn () => $route);
        $this->app->instance('request', $request);
        $this->actingAs($user);

        return app(WorkspaceNavigation::class)->forRequest($user, $request);
    }
}

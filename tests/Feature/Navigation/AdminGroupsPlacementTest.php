<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\User;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Global Admin lives in My Account only; organisation menus stay free of it (#1054).
 */
class AdminGroupsPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_organisation_menus_do_not_list_the_global_admin_area(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();
        $menu = $this->menuFor($admin, 'dashboard');

        foreach ($menu->topItems as $top) {
            if (! str_starts_with($top->key, 'module.')) {
                continue;
            }
            $groupKeys = array_map(static fn ($group) => $group->key, $top->groups);
            $this->assertNotContains('admin', $groupKeys, "{$top->key} must not host global Admin");
            foreach ($top->items() as $item) {
                $this->assertDoesNotMatchRegularExpression(
                    '#/admin(/|$)#',
                    parse_url($item->url, PHP_URL_PATH) ?? '',
                    "{$item->key} leaks Admin into {$top->key}",
                );
            }
        }
    }

    public function test_public_and_staff_without_admin_see_no_admin_group(): void
    {
        foreach (['service-user', 'staff'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $my = collect($this->menuFor($user, 'dashboard')->topItems)
                ->first(static fn ($top) => $top->key === 'account.my');
            $groupKeys = array_map(static fn ($group) => $group->key, $my->groups);
            $this->assertNotContains('admin', $groupKeys, "{$persona} must not see Admin");
        }
    }

    public function test_administrator_sees_global_admin_inside_my_account(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();
        $my = collect($this->menuFor($admin, 'dashboard')->topItems)
            ->first(static fn ($top) => $top->key === 'account.my');
        $groupKeys = array_map(static fn ($group) => $group->key, $my->groups);
        $this->assertContains('admin', $groupKeys);
        $this->assertContains(
            'account.admin.home',
            array_map(static fn ($item) => $item->key, $my->items()),
        );
    }

    private function menuFor(User $user, string $routeName)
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

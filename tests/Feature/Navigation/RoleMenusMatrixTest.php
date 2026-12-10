<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\User;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Role matrix for the four-menu model (#1059).
 */
class RoleMenusMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: list<string>, 2: list<string>}>
     */
    public static function matrix(): array
    {
        return [
            'service user' => ['service-user', ['for_you'], ['account']],
            'student' => ['student', ['for_you', 'staff'], ['account', 'staff_tools']],
            'volunteer' => ['volunteer', ['for_you', 'staff'], ['account', 'staff_tools']],
            'staff' => ['staff', ['for_you', 'staff'], ['account', 'staff_tools']],
            'administrator' => ['administrator', ['for_you', 'staff'], ['account', 'staff_tools', 'admin']],
        ];
    }

    /**
     * @param  list<string>  $orgGroups
     * @param  list<string>  $myAccountGroups
     */
    #[DataProvider('matrix')]
    public function test_role_sees_expected_groups(string $persona, array $orgGroups, array $myAccountGroups): void
    {
        $user = User::factory()->protectedRole($persona)->create();
        $menu = $this->menuFor($user, 'dashboard');

        $this->assertSame(
            [
                'module.apes-cic',
                'module.shelter-rescue',
                'module.pet-care-clinic',
                'account.my',
            ],
            array_map(static fn ($top) => $top->key, $menu->topItems),
        );

        foreach (array_slice($menu->topItems, 0, 3) as $top) {
            $this->assertSame(
                $orgGroups,
                array_map(static fn ($group) => $group->key, $top->groups),
                "{$persona} org groups for {$top->key}",
            );
        }

        $my = $menu->topItems[3];
        $this->assertSame(
            $myAccountGroups,
            array_map(static fn ($group) => $group->key, $my->groups),
            "{$persona} My Account groups",
        );
        $this->assertFalse($menu->showsPanelSwitch());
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

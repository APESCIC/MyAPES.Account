<?php

namespace Tests\Feature\Navigation;

use App\Core\Accounts\Permission;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\Navigation\NavGroup;
use App\Support\Navigation\NavItem;
use App\Support\Navigation\NavPanel;
use App\Support\Navigation\WorkspaceMenu;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    /**
     * @return array<string, array{0: ?string, 1: list<string>, 2: string}>
     */
    public static function personas(): array
    {
        return [
            'guest' => [null, [NavPanel::PUBLIC], 'Public'],
            'service user' => ['service-user', [NavPanel::STAFF], 'Account'],
            'student' => ['student', [NavPanel::STAFF], 'Staff'],
            'volunteer' => ['volunteer', [NavPanel::STAFF], 'Staff'],
            'staff' => ['staff', [NavPanel::STAFF], 'Staff'],
            'administrator' => ['administrator', [NavPanel::STAFF, NavPanel::ADMIN], 'Staff'],
            'super admin' => ['administrator', [NavPanel::STAFF, NavPanel::ADMIN], 'Staff'],
        ];
    }

    /**
     * @param  list<string>  $expectedPanels
     */
    #[DataProvider('personas')]
    public function test_each_persona_gets_only_the_panels_it_can_use(?string $persona, array $expectedPanels, string $firstPanelLabel): void
    {
        $user = $persona === null ? null : User::factory()->protectedRole($persona)->create();
        $menu = $this->menuFor($user, $user === null ? 'home' : 'dashboard');

        $this->assertSame($expectedPanels, array_keys($menu->panels));
        $this->assertSame($firstPanelLabel, $menu->panels[$expectedPanels[0]]->label);
        $this->assertFalse($menu->showsPanelSwitch());

        foreach ($menu->panels as $panel) {
            foreach ($panel->groups as $group) {
                $this->assertNotSame([], $group->items, "{$panel->key} group {$group->key} should have been dropped.");
            }
        }
    }

    public function test_every_shown_staff_link_is_reachable_for_each_persona(): void
    {
        foreach (['service-user', 'student', 'volunteer', 'staff', 'administrator'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $menu = $this->menuFor($user, 'dashboard');

            foreach ($menu->panels as $panel) {
                foreach ($panel->items() as $item) {
                    $this->actingAs($user)->get($item->url)->assertOk();
                }
            }

            foreach ($menu->topItems as $top) {
                foreach ($top->items() as $item) {
                    $url = strtok($item->url, '#');
                    $this->actingAs($user)->get($url)->assertOk();
                }
            }
        }
    }

    public function test_guest_public_panel_offers_sign_in_routes_and_no_staff_links(): void
    {
        $menu = $this->menuFor(null, 'home');
        $keys = $this->itemKeys($menu->panels[NavPanel::PUBLIC]);
        $simpleKeys = array_map(static fn (NavItem $item): string => $item->key, $menu->simpleLinks);

        $this->assertContains('public.login', $keys);
        $this->assertContains('public.register', $keys);
        // Staff Login lives in the footer only (#884).
        $this->assertNotContains('staff.login', $keys);
        $this->assertNotContains('dashboard', $keys);
        $this->assertSame([], $menu->quickActions);
        $this->assertContains('guest.ticket', $simpleKeys);
        $this->assertContains('bookings', $simpleKeys);
        $this->assertContains('help', $simpleKeys);
        $this->assertContains('public.login', $simpleKeys);
        $this->assertNotContains('staff.login', $simpleKeys);
    }

    public function test_administrator_admin_panel_shows_every_admin_group(): void
    {
        $admin = User::factory()->protectedRole('administrator')->create();

        $menu = $this->menuFor($admin, 'admin.index');
        $adminPanel = $menu->panels[NavPanel::ADMIN];
        $adminKeys = $this->itemKeys($adminPanel);
        $groupKeys = array_map(static fn (NavGroup $group): string => $group->key, $adminPanel->groups);

        $this->assertSame(
            ['overview', 'people', 'security', 'modules', 'communication', 'forms', 'knowledge-base', 'live-chat', 'system', 'support'],
            $groupKeys,
        );

        foreach ([
            'admin.overview',
            'admin.users',
            'admin.public-profiles',
            'admin.staff',
            'admin.security',
            'admin.audit-log',
            'admin.access',
            'admin.keys',
            'admin.sign-in-policy',
            'admin.modules',
            'admin.plugins',
            'admin.emails',
            'admin.emails.import',
            'admin.settings',
            'admin.maintenance',
        ] as $key) {
            $this->assertContains($key, $adminKeys);
        }

        $people = collect($adminPanel->groups)->first(static fn (NavGroup $group): bool => $group->key === 'people');
        $security = collect($adminPanel->groups)->first(static fn (NavGroup $group): bool => $group->key === 'security');
        $this->assertNotNull($people);
        $this->assertNotNull($security);
        $peopleKeys = array_map(static fn (NavItem $item): string => $item->key, $people->items);
        $securityKeys = array_map(static fn (NavItem $item): string => $item->key, $security->items);
        $this->assertContains('admin.public-profiles', $peopleKeys);
        $this->assertNotContains('admin.access', $peopleKeys);
        $this->assertContains('admin.access', $securityKeys);

        $emails = collect($adminPanel->items())->first(
            static fn (NavItem $item): bool => $item->key === 'admin.emails'
        );
        $this->assertNotNull($emails);
        $this->assertSame(__('admin.nav.emails'), $emails->label);
        $this->assertSame('Email Templates', $emails->label);
    }

    public function test_admin_panel_home_is_the_first_openable_child_and_empty_groups_drop(): void
    {
        $actor = $this->staffWith('admin.users.view');
        $admin = $this->menuFor($actor, 'dashboard')->panels[NavPanel::ADMIN];

        $this->assertSame(['people', 'support'], array_map(static fn (NavGroup $group): string => $group->key, $admin->groups));
        $this->assertNotContains('security', array_map(static fn (NavGroup $group): string => $group->key, $admin->groups));
        $this->assertSame(route('admin.public-accounts.index'), $admin->home()?->url);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>, 2: string, 3: string}>
     */
    public static function activeRoutes(): array
    {
        return [
            'dashboard' => ['dashboard', [], NavPanel::STAFF, 'dashboard'],
            'profile' => ['profile.edit', [], NavPanel::STAFF, 'profile'],
            'module home' => ['shelter.index', [], NavPanel::STAFF, 'module.shelter-rescue.home'],
            'plugin beats module prefix' => ['apes-cic.tickets.index', [], NavPanel::STAFF, 'module.apes-cic.tickets'],
            'pet profiles' => ['petcare.pets.index', [], NavPanel::STAFF, 'module.pet-care-clinic.pet-profiles'],
            'admin overview' => ['admin.index', [], NavPanel::ADMIN, 'admin.overview'],
            'public accounts' => ['admin.public-accounts.index', [], NavPanel::ADMIN, 'admin.users'],
            'public profiles' => ['admin.public-profiles.index', [], NavPanel::ADMIN, 'admin.public-profiles'],
            'staff accounts' => ['admin.staff-accounts.index', [], NavPanel::ADMIN, 'admin.staff'],
            'security overview' => ['admin.security.index', [], NavPanel::ADMIN, 'admin.security'],
            'security audit log' => ['admin.security.audit-log', [], NavPanel::ADMIN, 'admin.audit-log'],
            'keys and secrets' => ['admin.security.keys-and-secrets', [], NavPanel::ADMIN, 'admin.keys'],
            'sign-in policy' => ['admin.security.sign-in-policy', [], NavPanel::ADMIN, 'admin.sign-in-policy'],
            'access child page' => ['admin.roles.index', [], NavPanel::ADMIN, 'admin.access'],
            'plugin settings' => ['admin.modules.index', [], NavPanel::ADMIN, 'admin.plugins'],
            'email import beats emails' => ['admin.emails.import.index', [], NavPanel::ADMIN, 'admin.emails.import'],
            'emails' => ['admin.emails.inbound.index', [], NavPanel::ADMIN, 'admin.emails'],
            'help' => ['help', [], NavPanel::STAFF, 'help'],
        ];
    }

    /**
     * @param  array<string, string>  $query
     */
    #[DataProvider('activeRoutes')]
    public function test_the_current_route_resolves_exactly_one_active_item(string $routeName, array $query, string $panel, string $item): void
    {
        $superAdmin = User::factory()->protectedRole('administrator')->create();
        $menu = $this->menuFor($superAdmin, $routeName, $query);

        $this->assertSame($panel, $menu->currentPanelKey);
        $this->assertSame($item, $menu->activeItemKey);
        $this->assertCount(1, array_filter($menu->currentPanel()?->items() ?? [], $menu->isActive(...)));
    }

    public function test_a_user_page_activates_the_list_for_that_account_type(): void
    {
        $superAdmin = User::factory()->protectedRole('administrator')->create();
        $staffMember = User::factory()->protectedRole('staff')->create();
        $publicMember = User::factory()->protectedRole('service-user')->create();

        $this->assertSame('admin.staff', $this->menuFor($superAdmin, 'admin.staff-accounts.show', ['user' => (string) $staffMember->id])->activeItemKey);
        $this->assertSame('admin.users', $this->menuFor($superAdmin, 'admin.public-accounts.show', ['user' => (string) $publicMember->id])->activeItemKey);
    }

    public function test_an_unmapped_cloudron_user_page_activates_staff_users(): void
    {
        $superAdmin = User::factory()->protectedRole('administrator')->create();
        $unmapped = User::factory()->directoryIdentity('nav-unmapped')->create();

        $this->assertSame('admin.staff', $this->menuFor($superAdmin, 'admin.staff-accounts.show', ['user' => (string) $unmapped->id])->activeItemKey);
    }

    public function test_an_unmapped_account_does_not_get_staff_only_links(): void
    {
        $hybrid = User::factory()->create([
            'identity_type' => User::IDENTITY_HYBRID,
            'oidc_sub' => 'nav-hybrid',
        ]);
        $panel = $this->menuFor($hybrid, 'dashboard')->panels[NavPanel::STAFF];

        $this->assertSame('Account', $panel->label);
        $this->assertNotContains('callers', $this->itemKeys($panel));
        $this->assertNotContains('help.staff', $this->itemKeys($panel));
    }

    public function test_quick_actions_follow_create_permissions_and_panel_access(): void
    {
        foreach (['service-user', 'staff', 'administrator'] as $persona) {
            $user = User::factory()->protectedRole($persona)->create();
            $menu = $this->menuFor($user, 'dashboard');
            $keys = array_map(static fn ($action): string => $action->key, $menu->quickActions);

            foreach ($menu->quickActions as $action) {
                if (str_starts_with($action->key, 'create.')) {
                    [, $subCore, $module] = explode('.', $action->key, 3);
                    $this->assertTrue($user->can("{$subCore}.{$module}.create"), "{$persona} should not see {$action->key}.");
                    $this->actingAs($user)->get(strtok($action->url, '#'))->assertOk();
                }
            }

            $this->assertNotContains('view-site', $keys);
            $this->assertContains('account', $keys);
            $this->assertNotContains('switch.admin', $keys, $persona);
            $this->assertNotContains('switch.staff', $keys, 'The current panel is never offered as a switch.');
        }
    }

    public function test_navigation_permissions_live_in_the_builder_not_in_blade(): void
    {
        foreach (['layouts/app.blade.php', 'components/workspace/app-bar.blade.php', 'components/workspace/mega-menu.blade.php', 'components/workspace/user-menu.blade.php', 'components/workspace/drawer-nav.blade.php', 'components/workspace/panel-switch.blade.php'] as $view) {
            $source = (string) file_get_contents(resource_path('views/'.$view));

            foreach (['@can', '@canany', 'Gate::', '->can(', 'homeUrlFor', 'AdminPrimaryNav'] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $source, "{$view} computes navigation permissions.");
            }
        }
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function menuFor(?User $user, string $routeName, array $parameters = []): WorkspaceMenu
    {
        $request = Request::create(route($routeName, $parameters));
        $request->setLaravelSession(app('session.store'));
        $route = app('router')->getRoutes()->match($request);
        $route->bind($request);
        $request->setRouteResolver(static fn () => $route);

        foreach ($route->parameters() as $name => $value) {
            if ($name === 'user' && is_string($value)) {
                $route->setParameter($name, User::query()->findOrFail($value));
            }
        }

        $this->app->instance('request', $request);

        if ($user !== null) {
            $this->actingAs($user);
        }

        return app(WorkspaceNavigation::class)->forRequest($user, $request);
    }

    /**
     * @return list<string>
     */
    private function itemKeys(NavPanel $panel): array
    {
        return array_map(static fn (NavItem $item): string => $item->key, $panel->items());
    }

    private function staffWith(string $permissionName): User
    {
        $actor = User::factory()->protectedRole('staff')->create();
        $role = Role::query()->create(['name' => 'workspace-'.$permissionName, 'guard_name' => 'web']);
        $role->permissions()->attach(
            Permission::query()->where('name', $permissionName)->where('guard_name', 'web')->firstOrFail()->id,
        );
        app(AuthorizationRoleMaterializer::class)->grant($actor, $role, RoleSource::SOURCE_LOCAL, actor: $actor);

        return $actor;
    }
}

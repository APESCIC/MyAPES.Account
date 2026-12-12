<?php

namespace Tests\Feature;

use App\Core\Accounts\Permission;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShellNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_staff_never_see_admin_primary_nav(): void
    {
        $public = User::factory()->accessLevel(User::ROLE_SERVICE_USER)->create();
        $staff = User::factory()->accessLevel(User::ROLE_STAFF)->create();

        foreach ([$public, $staff] as $actor) {
            $this->actingAs($actor)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('data-workspace-panel-switch', false)
                ->assertDontSee('>Admin</a>', false)
                ->assertDontSee('<span>Super Admin</span>', false)
                ->assertDontSee('href="'.route('admin.index').'"', false)
                ->assertDontSee('href="'.route('superadmin.index').'"', false);
        }
    }

    public function test_administrator_sees_single_admin_primary_nav_without_super_admin_door(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-workspace-panel-switch', false)
            ->assertDontSee('data-nav-key="staff.admin"', false)
            ->assertSee('data-nav-key="user.admin"', false)
            ->assertDontSee('<span>Super Admin</span>', false)
            ->assertSee('href="'.route('admin.index').'"', false)
            ->assertDontSee('href="'.route('superadmin.index').'"', false);
    }

    public function test_super_admin_sees_single_admin_primary_nav_covering_all_children(): void
    {
        $superAdmin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-nav-key="user.admin"', false)
            ->assertDontSee('data-nav-key="staff.admin"', false)
            ->assertDontSee('<span>Super Admin</span>', false)
            ->assertSee('href="'.route('admin.index').'"', false)
            ->assertDontSee('href="'.route('superadmin.index').'"', false);

        $this->actingAs($superAdmin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('data-lucide="layout-dashboard"', false)
            ->assertSee('>Overview</span>', false)
            ->assertSee('>Public Accounts</span>', false)
            ->assertSee('>Staff Accounts</span>', false)
            ->assertSee('>'.__('workspace.groups.security').'</span>', false)
            ->assertSee('>Access</span>', false)
            ->assertSee('>'.__('workspace.groups.communication').'</span>', false)
            ->assertSee('>Plugins</span>', false)
            ->assertSee('>Maintenance</span>', false);
    }

    public function test_administrator_submenu_shows_every_admin_child(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('>Overview</span>', false)
            ->assertSee('>Public Accounts</span>', false)
            ->assertSee('>Staff Accounts</span>', false)
            ->assertSee('>'.__('workspace.groups.security').'</span>', false)
            ->assertSee('>Access</span>', false)
            ->assertSee('>'.__('admin.nav.security_overview').'</span>', false)
            ->assertSee('>'.__('admin.nav.audit_log').'</span>', false)
            ->assertSee('>'.__('admin.nav.keys_and_secrets').'</span>', false)
            ->assertSee('>'.__('admin.nav.sign_in_policy').'</span>', false)
            ->assertSee('>'.__('terms.public_profiles').'</span>', false)
            ->assertSee('>Plugins</span>', false)
            ->assertSee('>'.__('workspace.groups.communication').'</span>', false)
            ->assertSee('>'.__('admin.nav.emails').'</span>', false)
            ->assertSee('>'.__('admin.nav.email_import').'</span>', false)
            ->assertSee('>Maintenance</span>', false);

        $this->assertSame('Email Templates', __('admin.nav.emails'));
    }

    public function test_admin_child_urls_fail_closed_without_matching_permission(): void
    {
        $staff = User::factory()->accessLevel(User::ROLE_STAFF)->create();

        foreach ([
            '/admin/access',
            '/admin/modules',
            '/admin/maintenance',
            '/admin/emails/import',
            '/admin/security',
            '/admin/security/audit-log',
            '/admin/security/keys-and-secrets',
            '/admin/security/sign-in-policy',
            '/admin/public-profiles',
            '/superadmin',
        ] as $path) {
            $this->actingAs($staff)->get($path)->assertForbidden();
        }

        $this->actingAs($staff)->get('/admin')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
    }

    public function test_legacy_superadmin_paths_redirect_into_admin_equivalents(): void
    {
        $superAdmin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($superAdmin)
            ->get('/superadmin')
            ->assertRedirect(route('admin.index'));
        $this->actingAs($superAdmin)
            ->get('/superadmin?range=7')
            ->assertRedirect(route('admin.index', ['range' => 7]));
        $this->actingAs($superAdmin)
            ->get('/superadmin/plugins')
            ->assertRedirect(route('admin.modules.index'));
        $this->actingAs($superAdmin)
            ->get('/superadmin/modules')
            ->assertRedirect(route('admin.modules.index'));
        $this->actingAs($superAdmin)
            ->get('/superadmin/groups')
            ->assertRedirect(route('admin.groups.index'));

        $this->actingAs($superAdmin)
            ->followingRedirects()
            ->get('/superadmin')
            ->assertOk()
            ->assertSee(__('admin.control_centre.title'), false)
            ->assertSee('data-kpi="enabled-modules"', false);
    }

    public function test_admin_access_shell_permission_does_not_paint_admin_primary_nav(): void
    {
        $actor = User::factory()->accessLevel(User::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'shell-access-only',
            'guard_name' => 'web',
        ]);
        $permission = Permission::query()
            ->where('name', AuthorizationProfile::PERMISSION_ADMIN_ACCESS)
            ->where('guard_name', 'web')
            ->firstOrFail();
        $role->permissions()->attach($permission->id);
        app(AuthorizationRoleMaterializer::class)->grant(
            $actor,
            $role,
            RoleSource::SOURCE_LOCAL,
            actor: $actor,
        );

        $this->actingAs($actor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-workspace-panel-switch', false);

        $this->actingAs($actor)->get(route('admin.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.modules.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('superadmin.index'))->assertForbidden();
    }

    public function test_admin_primary_nav_links_to_first_openable_child(): void
    {
        $actor = User::factory()->accessLevel(User::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'users-view-only',
            'guard_name' => 'web',
        ]);
        $permission = Permission::query()
            ->where('name', 'admin.users.view')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $role->permissions()->attach($permission->id);
        app(AuthorizationRoleMaterializer::class)->grant(
            $actor,
            $role,
            RoleSource::SOURCE_LOCAL,
            actor: $actor,
        );

        $this->actingAs($actor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-nav-key="user.admin"', false)
            ->assertSee('href="'.route('admin.public-accounts.index').'"', false)
            ->assertDontSee('href="'.route('admin.index').'"', false);
    }

    public function test_technical_overview_extras_render_for_administrators(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('data-kpi="total-accounts"', false)
            ->assertSee('data-kpi="enabled-modules"', false)
            ->assertSee('Created versus closed');
    }
}

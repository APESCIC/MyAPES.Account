<?php

namespace Tests\Feature\Forms;

use App\Core\Access\PermissionNaming;
use App\Core\Accounts\Permission;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\PermissionDescriptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Core forms.manage permission (#997).
 */
class FormsManagePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_forms_manage_is_seeded_and_held_by_administrator_groups(): void
    {
        $profile = app(AuthorizationProfile::class);
        $matrix = $profile->permissionMatrix();

        $this->assertContains(
            AuthorizationProfile::PERMISSION_FORMS_MANAGE,
            $matrix[AuthorizationProfile::ROLE_ADMINISTRATOR],
        );
        $this->assertNotContains(
            AuthorizationProfile::PERMISSION_FORMS_MANAGE,
            $matrix[AuthorizationProfile::ROLE_STAFF],
        );

        $this->assertDatabaseHas('permissions', [
            'name' => AuthorizationProfile::PERMISSION_FORMS_MANAGE,
            'guard_name' => 'web',
            'is_code_owned' => true,
        ]);

        $permissionId = (int) app('db')->table('permissions')
            ->where('guard_name', 'web')
            ->where('name', AuthorizationProfile::PERMISSION_FORMS_MANAGE)
            ->value('id');

        $administratorRoleId = (int) Role::query()
            ->where('guard_name', 'web')
            ->where('name', AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->value('id');

        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $administratorRoleId,
            'permission_id' => $permissionId,
        ]);

        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $this->actingAs($administrator);

        $this->assertTrue(
            Gate::forUser($administrator)->allows(AuthorizationProfile::PERMISSION_FORMS_MANAGE),
        );
    }

    public function test_catalogue_uses_core_naming_and_plain_words(): void
    {
        $name = AuthorizationProfile::PERMISSION_FORMS_MANAGE;

        $this->assertTrue(PermissionNaming::matchesConvention($name));
        $this->assertSame(PermissionNaming::LAYER_CORE, PermissionNaming::layer($name));
        $this->assertSame('Manage forms', PermissionDescriptions::title($name));
        $this->assertStringContainsString(
            'Admin → Forms',
            PermissionDescriptions::description($name),
        );
        $this->assertFalse(
            app(AuthorizationProfile::class)->isAdministratorOnlyPermission($name),
        );
    }

    public function test_administrator_can_grant_forms_manage_to_a_job_role_and_members_gain_it(): void
    {
        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $staff = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->create();
        $role = Role::query()->create([
            'name' => 'forms-editor',
            'guard_name' => 'web',
        ]);

        $this->actingAs($administrator)
            ->put("/admin/access/job-roles/{$role->id}", [
                'name' => 'forms-editor',
                'permissions' => [AuthorizationProfile::PERMISSION_FORMS_MANAGE],
            ])
            ->assertRedirect("/admin/access/job-roles/{$role->id}");

        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );

        $staff = $staff->fresh();
        $this->actingAs($staff);

        $this->assertTrue(
            Gate::forUser($staff)->allows(AuthorizationProfile::PERMISSION_FORMS_MANAGE),
        );
    }

    public function test_staff_without_admin_rights_cannot_grant_forms_manage(): void
    {
        $staff = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->create();
        $role = Role::query()->create([
            'name' => 'forms-attempt',
            'guard_name' => 'web',
        ]);

        $this->actingAs($staff)
            ->put("/admin/access/job-roles/{$role->id}", [
                'name' => 'forms-attempt',
                'permissions' => [AuthorizationProfile::PERMISSION_FORMS_MANAGE],
            ])
            ->assertForbidden();

        $permissionId = Permission::query()
            ->where('name', AuthorizationProfile::PERMISSION_FORMS_MANAGE)
            ->where('guard_name', 'web')
            ->value('id');

        $this->assertDatabaseMissing('role_has_permissions', [
            'role_id' => $role->id,
            'permission_id' => $permissionId,
        ]);
    }
}
<?php

namespace Tests\Feature\Admin;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use App\Core\Addons\AddonRegistry;
use App\Core\Integrations\CoreIntegrations;
use App\Services\AuthorizationMetadataSynchronizer;
use App\Services\AuthorizationProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddonPermissionAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(AuthorizationProfile::class)->flushRuntimeCache();
        app(AuthorizationMetadataSynchronizer::class)->synchronize();
    }

    public function test_staff_without_addon_manage_cannot_enable_an_addon(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $addons = app(AddonRegistry::class);

        $this->assertTrue($addons->isEnabled(CoreIntegrations::TINYMCE));

        $this->actingAs($staff)
            ->post(route('admin.addons.disable', CoreIntegrations::TINYMCE))
            ->assertForbidden();

        $this->assertTrue($addons->isEnabled(CoreIntegrations::TINYMCE));
        $this->assertSame(0, AuditLog::query()->where('event', 'admin.addon.disabled')->count());
    }

    public function test_administrator_enablement_is_audited_without_secrets(): void
    {
        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $addons = app(AddonRegistry::class);

        $this->actingAs($admin)
            ->from(route('admin.settings.show', 'integrations'))
            ->post(route('admin.addons.disable', CoreIntegrations::TINYMCE))
            ->assertRedirect();

        $this->assertFalse($addons->isEnabled(CoreIntegrations::TINYMCE));

        $entry = AuditLog::query()->where('event', 'admin.addon.disabled')->latest('id')->first();
        $this->assertNotNull($entry);
        $this->assertSame($admin->id, $entry->user_id);
        $this->assertSame(CoreIntegrations::TINYMCE, $entry->context['package'] ?? null);
        $this->assertSame('disable', $entry->context['action'] ?? null);
        $this->assertArrayNotHasKey('api_key', $entry->context ?? []);
        $this->assertArrayNotHasKey('secret', $entry->context ?? []);

        $this->actingAs($admin)
            ->from(route('admin.settings.show', 'integrations'))
            ->post(route('admin.addons.enable', CoreIntegrations::TINYMCE))
            ->assertRedirect();

        $this->assertTrue($addons->isEnabled(CoreIntegrations::TINYMCE));
        $enabled = AuditLog::query()->where('event', 'admin.addon.enabled')->latest('id')->first();
        $this->assertNotNull($enabled);
        $this->assertSame(CoreIntegrations::TINYMCE, $enabled->context['package'] ?? null);
        $this->assertSame('enable', $enabled->context['action'] ?? null);
    }

    public function test_administrator_role_is_granted_addon_permissions(): void
    {
        User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();

        $roleId = \Illuminate\Support\Facades\DB::table('roles')
            ->where('name', AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->where('guard_name', 'web')
            ->value('id');
        $permissionIds = \Illuminate\Support\Facades\DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', ['admin.addons.view', 'admin.addons.manage'])
            ->pluck('id');

        $this->assertCount(2, $permissionIds);
        $this->assertSame(
            2,
            \Illuminate\Support\Facades\DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->whereIn('permission_id', $permissionIds)
                ->count(),
        );
        $this->assertTrue(app(AuthorizationProfile::class)->isAdministratorOnlyPermission('admin.addons.manage'));
    }
}

<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\Navigation\NavPanel;
use App\Support\Navigation\WorkspaceNavigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Scoped Forms access for Manage forms holders (#998).
 */
class FormsScopedAccessTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Scoped copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_forms_holder_reaches_forms_and_gets_denied_elsewhere_with_audit(): void
    {
        $holder = $this->formsHolder();

        $this->actingAs($holder)
            ->get(route('admin.forms.index'))
            ->assertOk();

        $this->actingAs($holder)
            ->get(route('admin.forms.show', 'tickets.embed.'.$this->embed->id))
            ->assertOk();

        $this->actingAs($holder)
            ->get(route('admin.index'))
            ->assertRedirect(route('admin.forms.index'));

        foreach ([
            route('admin.access.index'),
            route('admin.security.index'),
            route('admin.settings.show', 'general'),
        ] as $url) {
            $this->actingAs($holder)->get($url)->assertForbidden();
        }

        $this->assertTrue(
            AuditLog::query()
                ->where('event', 'authorization.admin_denied')
                ->where('user_id', $holder->id)
                ->where('context->route_name', 'admin.access.index')
                ->exists(),
        );
    }

    public function test_holder_cannot_delete_copy_or_change_threshold(): void
    {
        $holder = $this->formsHolder();
        $key = 'tickets.embed.'.$this->embed->id;

        $this->actingAs($holder)
            ->get(route('admin.forms.show', $key))
            ->assertOk()
            ->assertDontSee(__('admin.forms.copies.delete'))
            ->assertDontSee('name="spam_score_threshold"', false);

        $this->actingAs($holder)
            ->delete(route('admin.forms.ticket-copy.destroy', $key), [
                'confirm_name' => $this->embed->name,
            ])
            ->assertForbidden();

        $before = $this->embed->spam_score_threshold;
        $this->actingAs($holder)
            ->put(route('admin.forms.spam.update', $key), [
                'spam_score_threshold' => 0.2,
                'honeypot_enabled' => 1,
            ])
            ->assertRedirect();

        $this->embed->refresh();
        $this->assertSame($before, $this->embed->spam_score_threshold);
    }

    public function test_staff_without_permission_sees_no_forms_link(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $menu = app(WorkspaceNavigation::class)->forRequest($staff, Request::create('/dashboard', 'GET'));
        $userKeys = array_map(static fn ($item) => $item->key, $menu->userMenuItems);
        $topKeys = array_map(static fn ($item) => $item->key, $menu->topItems);

        $this->assertNotContains('user.forms', $userKeys);
        $this->assertNotContains('user.forms-admin', $userKeys);
        $this->assertNotContains('staff.forms', $topKeys);
        $this->assertFalse(isset($menu->panels['admin']));

        $this->actingAs($staff)->get(route('admin.forms.index'))->assertForbidden();
    }

    public function test_forms_holder_sees_forms_in_staff_top_menu_and_ctrl_k(): void
    {
        $holder = $this->formsHolder();
        $this->actingAs($holder);
        $this->assertTrue(Gate::forUser($holder)->allows(AuthorizationProfile::PERMISSION_FORMS_MANAGE));

        $menu = app(WorkspaceNavigation::class)->forRequest($holder, Request::create('/dashboard', 'GET'));
        $topKeys = array_map(static fn ($item) => $item->key, $menu->topItems);
        $userKeys = array_map(static fn ($item) => $item->key, $menu->userMenuItems);

        $this->assertTrue(
            in_array('staff.forms', $topKeys, true) || in_array('user.forms-admin', $userKeys, true),
            'Expected Forms in staff top menu or user menu, got top: '.implode(', ', $topKeys).' user: '.implode(', ', $userKeys),
        );
        $this->assertArrayHasKey(NavPanel::ADMIN, $menu->panels);

        $this->actingAs($holder)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSee('Forms');
    }

    private function formsHolder(): User
    {
        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'forms-holder',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $staff->fresh()->load('roles.permissions');
    }
}
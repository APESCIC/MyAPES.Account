<?php

namespace Tests\Feature\Admin;

use App\Core\Accounts\User;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ControlCentreCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_admin_index_shows_control_centre_heading_for_administrator(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee(__('admin.control_centre.title'), false)
            ->assertSee('data-table="control-centre-health"', false)
            ->assertSee('data-health-item="mail"', false)
            ->assertSee('data-health-item="sign_in"', false)
            ->assertSee('data-health-item="packages"', false);
    }

    public function test_catalogue_tabs_are_reachable_for_administrator(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        foreach (['core', 'modules', 'plugins', 'extensions', 'addons'] as $tab) {
            $this->actingAs($admin)
                ->get(route('admin.catalogue.show', ['tab' => $tab]))
                ->assertOk()
                ->assertSee(__('admin.catalogue.tabs.'.$tab), false);
        }
    }

    public function test_staff_without_module_view_cannot_open_catalogue_or_plugin_detail(): void
    {
        $staff = User::factory()->accessLevel(User::ROLE_STAFF)->create();

        $this->actingAs($staff)->get(route('admin.catalogue.show'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.plugins.show', 'recruitment'))->assertForbidden();
    }

    public function test_recruitment_plugin_detail_lists_shipped_forms_extension(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        ModuleInstallation::query()->updateOrCreate(
            ['sub_core_key' => 'apes-cic', 'module_key' => 'recruitment'],
            ['enabled' => true, 'lock_version' => 1, 'installed_at' => now()],
        );

        $this->actingAs($admin)
            ->get(route('admin.plugins.show', 'recruitment'))
            ->assertOk()
            ->assertSee('Forms', false)
            ->assertSee('recruitment.forms', false)
            ->assertSee(__('admin.catalogue.extension_shipped'), false)
            ->assertSee(__('admin.plugins.manage_forms'), false);
    }
}

<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormRegistry;
use App\Services\Admin\FormHubListService;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use Tests\TestCase;

/**
 * Recruitment plugin-scoped forms list (#1101).
 */
class RecruitmentPluginFormsListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_forms_manage_sees_job_application_on_plugin_forms_list(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'recruitment'));

        $response->assertOk()
            ->assertSeeText('Job application')
            ->assertSee('href="'.route('admin.forms.show', 'recruitment.job-application').'"', false)
            ->assertSeeText(__('admin.forms.statuses.live'));
    }

    public function test_without_forms_manage_returns_forbidden(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertForbidden();
    }

    public function test_plugin_list_keys_match_admin_forms_registry_rows(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $registry = app(FormRegistry::class);
        $list = app(FormHubListService::class);

        $scoped = $list->filtered($registry, $admin, ownerPlugin: 'recruitment')
            ->map(static fn ($form) => $form->key)
            ->sort()
            ->values()
            ->all();

        $fromRegistry = collect($registry->all())
            ->filter(static fn ($form) => ($form->ownerPlugin ?? null) === 'recruitment')
            ->map(static fn ($form) => $form->key)
            ->sort()
            ->values()
            ->all();

        $this->assertSame($fromRegistry, $scoped);
        $this->assertContains('recruitment.job-application', $scoped);

        $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertOk()
            ->assertSeeText('Job application')
            ->assertSee('href="'.route('admin.forms.show', 'recruitment.job-application').'"', false);

        $this->actingAs($admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSeeText('Job application')
            ->assertSee('href="'.route('admin.forms.show', 'recruitment.job-application').'"', false);
    }

    public function test_plugin_detail_shows_manage_forms_when_permitted(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.plugins.show', 'recruitment'))
            ->assertOk()
            ->assertSee('data-plugin-manage-forms', false)
            ->assertSee('href="'.route('admin.plugins.forms.index', 'recruitment').'"', false)
            ->assertSeeText(__('admin.plugins.manage_forms'))
            ->assertSee('data-extension-manage-forms="'.RecruitmentFormsExtension::KEY.'"', false)
            ->assertSeeText(__('admin.catalogue.extension_shipped'));
    }
}

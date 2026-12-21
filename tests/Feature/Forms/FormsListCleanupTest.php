<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Core\Forms\FormDefinition;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Forms list clean-up: New form, type badges, chips and actions (#1148).
 */
class FormsListCleanupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_admin_and_forms_manage_holder_see_the_new_form_button(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.new_form'))
            ->assertSee('href="'.route('admin.forms.create').'"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.create'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.create.heading'));

        $holder = $this->formsHolder();

        $this->actingAs($holder)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.new_form'));

        $this->actingAs($holder)
            ->get(route('admin.forms.create'))
            ->assertOk();
    }

    public function test_staff_without_forms_manage_cannot_see_or_use_new_form(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->get(route('admin.forms.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('admin.forms.create'))
            ->assertForbidden();
    }

    public function test_every_listed_form_shows_its_type_badge(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSee('form-type-badge', false)
            ->getContent();

        if (preg_match_all('/<tr data-form-key="([^"]+)"[\s\S]*?<\/tr>/', $html, $rows, PREG_SET_ORDER) < 1) {
            $this->fail('The Forms list has no rows.');
        }

        foreach ($rows as $row) {
            $this->assertStringContainsString('form-type-badge', $row[0], $row[1]);
            $this->assertMatchesRegularExpression(
                '/Ticket form|Bookings form|Recruitment form|Custom form|System form/',
                html_entity_decode(strip_tags($row[0])),
                $row[1],
            );
        }
    }

    public function test_type_chips_filter_the_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSee('aria-label="'.__('admin.forms.filters.type_chips').'"', false)
            ->assertDontSee('id="forms-type"', false)
            ->assertDontSee('id="forms-embedding"', false)
            ->assertSee('id="forms-q"', false)
            ->assertSee('id="forms-status"', false)
            ->assertSee('id="forms-module"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_TICKET]))
            ->assertOk()
            ->assertSeeText('Open a ticket')
            ->assertDontSeeText('Book an appointment')
            ->assertSee('aria-current="page"', false);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_BOOKINGS]))
            ->assertOk()
            ->assertSeeText('Book an appointment')
            ->assertDontSeeText('Open a ticket')
            ->assertSeeText(__('admin.forms.embedding.link'));
    }

    public function test_list_shows_open_and_copy_actions_and_embedding_labels(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.actions.open'))
            ->assertSeeText(__('admin.forms.make_a_copy'))
            ->assertSeeText(__('admin.forms.embedding.link'))
            ->assertSeeText(__('admin.forms.embedding.not_embeddable'))
            ->assertDontSeeText('Create a MyAPES account');

        $this->actingAs($this->admin)
            ->post(route('admin.forms.copy', 'tickets.open-a-ticket'))
            ->assertRedirect();

        $this->assertDatabaseHas('ticket_embed_forms', [
            'name' => 'Copy of Open a ticket',
        ]);
    }

    private function formsHolder(): User
    {
        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'forms-holder-list',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $staff->fresh()->load('roles.permissions');
    }
}

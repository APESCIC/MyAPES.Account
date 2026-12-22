<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Tickets\Models\TicketEmbedForm;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Three-step create wizard (#1151).
 */
class CreateFormWizardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_creating_a_form_takes_three_steps_and_lands_as_a_draft(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.create'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.create.step', ['current' => 1]))
            ->assertSeeText(__('admin.forms.types.ticket'))
            ->assertSeeText(__('admin.forms.create.system_help'));

        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.type'), ['type' => FormDefinition::TYPE_CUSTOM])
            ->assertRedirect(route('admin.forms.create', ['step' => 2, 'type' => FormDefinition::TYPE_CUSTOM]));

        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.start'), [
                'type' => FormDefinition::TYPE_CUSTOM,
                'start' => 'blank',
            ])
            ->assertRedirect();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_CUSTOM,
                'start' => 'blank',
                'name' => 'Clinic contact',
                'service' => 'Pet Care Clinic',
                'confirmation_text' => 'Thank you. We will reply by email.',
            ]);

        $form = CustomForm::query()->where('name', 'Clinic contact')->first();
        $this->assertNotNull($form);
        $this->assertSame(CustomForm::STATUS_DRAFT, $form->status);
        $response->assertRedirect(route('admin.forms.show', 'custom.form.'.$form->id));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'custom.form.'.$form->id))
            ->assertOk()
            ->assertSeeText('Clinic contact')
            ->assertSeeText(__('admin.forms.statuses.draft'));
    }

    public function test_ticket_and_bookings_drafts_are_created_from_the_wizard(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_TICKET,
                'start' => 'default',
                'source' => 'tickets.open-a-ticket',
                'name' => 'Shelter ticket draft',
                'enabled_services' => ['shelter-rescue'],
            ])
            ->assertRedirect();

        $ticket = TicketEmbedForm::query()->where('name', 'Shelter ticket draft')->first();
        $this->assertNotNull($ticket);
        $this->assertSame(TicketEmbedForm::STATUS_DRAFT, $ticket->status);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_BOOKINGS,
                'start' => 'blank',
                'name' => 'Clinic bookings draft',
                'service' => 'Pet Care Clinic',
            ])
            ->assertRedirect();

        $bookings = CustomForm::query()->where('name', 'Clinic bookings draft')->first();
        $this->assertNotNull($bookings);
        $this->assertSame(CustomForm::STATUS_DRAFT, $bookings->status);
        $this->assertSame(FormDefinition::TYPE_BOOKINGS, app(FormRegistry::class)->find('custom.form.'.$bookings->id)?->type);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_RECRUITMENT,
                'start' => 'default',
                'name' => 'Weekend volunteer draft',
            ])
            ->assertRedirect();

        $volunteer = RecruitmentForm::query()->where('name', 'Weekend volunteer draft')->first();
        $this->assertNotNull($volunteer);
        $this->assertSame(RecruitmentForm::STATUS_DRAFT, $volunteer->status);
    }

    public function test_system_form_cannot_be_created_from_the_wizard(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.forms.create'))
            ->followingRedirects()
            ->post(route('admin.forms.create.type'), ['type' => FormDefinition::TYPE_SYSTEM])
            ->assertOk()
            ->assertSeeText(__('admin.forms.create.errors.system'));

        $this->actingAs($this->admin)
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_SYSTEM,
                'start' => 'blank',
                'name' => 'Should not exist',
            ])
            ->assertSessionHasErrors('type');

        $this->assertNull(CustomForm::query()->where('name', 'Should not exist')->first());
    }

    public function test_only_admins_and_forms_manage_holders_can_use_the_wizard(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)->get(route('admin.forms.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.forms.create.type'), ['type' => 'custom'])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.forms.create.store'), [
            'type' => 'custom',
            'start' => 'blank',
            'name' => 'Nope',
        ])->assertForbidden();

        $holder = $this->formsHolder();
        $this->actingAs($holder)->get(route('admin.forms.create'))->assertOk();
        $this->actingAs($holder)
            ->post(route('admin.forms.create.type'), ['type' => FormDefinition::TYPE_CUSTOM])
            ->assertRedirect();
    }

    public function test_validation_errors_are_shown_next_to_the_field_in_uk_english(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.forms.create', ['step' => 3, 'type' => 'custom', 'start' => 'blank']))
            ->followingRedirects()
            ->post(route('admin.forms.create.store'), [
                'type' => FormDefinition::TYPE_CUSTOM,
                'start' => 'blank',
                'name' => '',
            ])
            ->assertOk()
            ->assertSee('id="wizard-name-error"', false)
            ->assertSeeText('The Form name field is required.');
    }

    private function formsHolder(): User
    {
        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'forms-wizard-'.uniqid(),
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

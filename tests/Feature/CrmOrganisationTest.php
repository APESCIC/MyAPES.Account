<?php

namespace Tests\Feature;

use App\Core\Accounts\CrmOrganisation;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmOrganisationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_staff_can_create_organisation_link_person_and_see_it_on_360(): void
    {
        $staff = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->create();
        $person = User::factory()->create([
            'identity_type' => User::IDENTITY_LOCAL,
            'name' => 'Example Person',
        ]);

        $this->actingAs($staff)
            ->post(route('clients.organisations.store', $person), [
                'name' => 'Example Community Group',
                'notes' => 'Demo organisation',
            ])
            ->assertRedirect(route('clients.show', ['client' => $person, 'tab' => 'overview']));

        $organisation = CrmOrganisation::query()->where('name', 'Example Community Group')->first();
        $this->assertNotNull($organisation);
        $this->assertTrue($organisation->people()->where('users.id', $person->id)->exists());
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'crm_organisation.created',
            'auditable_type' => 'crm_organisation',
            'auditable_id' => $organisation->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'crm_organisation.person_linked',
            'auditable_type' => 'crm_organisation',
            'auditable_id' => $organisation->id,
        ]);

        $this->actingAs($staff)
            ->get(route('clients.show', ['client' => $person, 'tab' => 'overview']))
            ->assertOk()
            ->assertSee('Example Community Group')
            ->assertSee(route('organisations.show', $organisation), false);

        $this->actingAs($staff)
            ->get(route('organisations.show', $organisation))
            ->assertOk()
            ->assertSee('Example Person');
    }

    public function test_public_users_cannot_browse_organisations(): void
    {
        $public = User::factory()->create();
        $organisation = CrmOrganisation::query()->create([
            'name' => 'Hidden Group',
            'created_by' => null,
        ]);

        $this->actingAs($public)
            ->get(route('organisations.index'))
            ->assertForbidden();

        $this->actingAs($public)
            ->get(route('organisations.show', $organisation))
            ->assertForbidden();

        $this->actingAs($public)
            ->post(route('organisations.store'), ['name' => 'Should fail'])
            ->assertForbidden();
    }
}

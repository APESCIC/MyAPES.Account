<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\WorkbenchQueues;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\SupportTicket;
use Tests\TestCase;

/**
 * Role fixtures for workbench / 360 / organisations (#1113).
 */
class WorkbenchRoleFixturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_role_fixtures_cover_workbench_access_and_ui_rules(): void
    {
        $public = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $student = User::factory()->protectedRole(AuthorizationProfile::ROLE_STUDENT)->create();
        $volunteer = User::factory()->protectedRole(AuthorizationProfile::ROLE_VOLUNTEER)->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->assertFalse(WorkbenchQueues::hasAccess($public));
        $this->assertTrue(WorkbenchQueues::hasAccess($student));
        $this->assertTrue(WorkbenchQueues::hasAccess($volunteer));
        $this->assertTrue(WorkbenchQueues::hasAccess($staff));

        foreach ([$student, $volunteer] as $roleUser) {
            $this->assertFalse($roleUser->can('apes-cic.tickets.delete'));
            $this->assertFalse($roleUser->can('apes-cic.cases.delete'));
        }

        $owner = User::factory()->create();
        $ticket = SupportTicket::query()->create([
            'sub_core_key' => 'apes-cic',
            'user_id' => $owner->id,
            'assigned_to' => $volunteer->id,
            'service_area' => 'it',
            'subject' => 'Volunteer queue fixture',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Role fixture',
        ]);

        $this->actingAs($volunteer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-workbench="home"', false)
            ->assertSee('Your workbench')
            ->assertSee('Volunteer queue fixture')
            ->assertDontSee('overflow-x: scroll');

        $this->actingAs($public)
            ->get(route('organisations.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('help.staff'))
            ->assertOk()
            ->assertSee(__('help.staff.dashboard.heading'))
            ->assertSee(__('help.staff.clients.organisations'));

        $this->assertSame($ticket->assigned_to, $volunteer->id);
    }
}

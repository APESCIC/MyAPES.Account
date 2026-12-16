<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Tickets\Models\SupportTicket;
use Tests\TestCase;

class AccountMyRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_example_records_show_state_and_a_link(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $ticket = SupportTicket::query()->create([
            'user_id' => $user->id,
            'service_area' => 'it',
            'subject' => 'Own kennel enquiry',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Own ticket',
        ]);
        $application = RecruitmentApplication::factory()->create([
            'user_id' => $user->id,
            'status' => RecruitmentApplication::STATUS_SUBMITTED,
            'staff_notes' => 'Staff only note',
        ]);
        $application->recruitmentRole->update(['title' => 'Foster volunteer']);

        $this->actingAs($user)
            ->get(route('account.requests'))
            ->assertOk()
            ->assertSee('Own kennel enquiry', false)
            ->assertSee(__('account.settings.requests_list.statuses.open'), false)
            ->assertSee('href="'.route('apes-cic.tickets.show', $ticket).'"', false)
            ->assertSee('Foster volunteer', false)
            ->assertSee(__('account.settings.requests_list.statuses.submitted'), false)
            ->assertSee('href="'.route('recruitment.applications.show', $application).'"', false)
            ->assertDontSee('Staff only note', false);
    }

    public function test_empty_state_when_the_person_has_no_records(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.requests'))
            ->assertOk()
            ->assertSee(__('account.settings.requests_list.empty'), false);
    }

    public function test_staff_with_view_all_still_see_only_their_own_records(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $other = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();

        SupportTicket::query()->create([
            'user_id' => $staff->id,
            'service_area' => 'it',
            'subject' => 'Staff own ticket',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Own',
        ]);
        SupportTicket::query()->create([
            'user_id' => $other->id,
            'service_area' => 'it',
            'subject' => 'Someone else ticket',
            'priority' => 'medium',
            'status' => 'closed',
            'description' => 'Other',
        ]);
        RecruitmentApplication::factory()->create([
            'user_id' => $other->id,
            'staff_notes' => 'Hidden other application note',
        ]);
        $other->refresh();
        $otherApplication = RecruitmentApplication::query()->where('user_id', $other->id)->first();
        $otherApplication?->recruitmentRole->update(['title' => 'Other person role']);

        $this->actingAs($staff)
            ->get(route('account.requests'))
            ->assertOk()
            ->assertSee('Staff own ticket', false)
            ->assertDontSee('Someone else ticket', false)
            ->assertDontSee('Other person role', false)
            ->assertDontSee('Hidden other application note', false);
    }
}

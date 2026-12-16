<?php

namespace Tests\Feature;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentApplication;
use Plugins\Tickets\Models\SupportTicket;
use Tests\TestCase;

class AccountConsentsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_preferences_still_save_through_the_current_action(): void
    {
        config(['myapes.consent.policy_version' => '2026-12-test']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.consents'))
            ->put(route('account.privacy.contact-preferences.update'), [
                'channel' => 'calls',
                'granted' => '1',
            ])
            ->assertRedirect(route('account.consents').'#contact-preferences');

        $user->refresh();
        $this->assertTrue((bool) $user->contactPreference?->calls);
        $this->assertNotNull($user->contactPreference?->confirmed_at);
        $this->assertSame('2026-12-test', $user->contactPreference?->policy_version);

        $this->actingAs($user)
            ->get(route('account.consents'))
            ->assertOk()
            ->assertSee('id="contact-preferences"', false)
            ->assertSee('id="email-opt-in"', false)
            ->assertSee(__('account.settings.consents.confirmed', [
                'date' => $user->contactPreference->confirmed_at->timezone((string) config('app.timezone'))->format('j F Y, H:i'),
            ]), false);
    }

    public function test_form_consent_dates_are_shown_and_other_people_are_hidden(): void
    {
        $user = User::factory()->create([
            'registration_consented_at' => '2026-01-02 09:30:00',
        ]);
        $other = User::factory()->create();

        SupportTicket::query()->create([
            'user_id' => $user->id,
            'service_area' => 'it',
            'subject' => 'Own consented ticket',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Own',
            'guest_consented_at' => '2026-02-03 10:00:00',
        ]);
        SupportTicket::query()->create([
            'user_id' => $other->id,
            'service_area' => 'it',
            'subject' => 'Other consented ticket',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Other',
            'guest_consented_at' => '2026-02-04 10:00:00',
        ]);

        $application = RecruitmentApplication::factory()->create(['user_id' => $user->id]);
        $application->recruitmentRole->update(['title' => 'Own foster role']);
        AuditLog::query()->create([
            'user_id' => $user->id,
            'event' => 'recruitment.application.consent_recorded',
            'auditable_type' => $application->getMorphClass(),
            'auditable_id' => $application->id,
            'context' => ['policy_version' => '2026-11'],
        ]);

        $this->actingAs($user)
            ->get(route('account.consents'))
            ->assertOk()
            ->assertSee(__('account.settings.consents.registration'), false)
            ->assertSee('Own consented ticket', false)
            ->assertSee('Own foster role', false)
            ->assertSee('Recorded', false)
            ->assertDontSee('Other consented ticket', false);
    }
}

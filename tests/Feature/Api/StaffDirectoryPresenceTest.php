<?php

namespace Tests\Feature\Api;

use App\Core\Accounts\StaffProfile;
use App\Core\Accounts\User;
use App\Core\Api\ApiAbilities;
use App\Core\Api\ApiClient;
use App\Services\AuthorizationProfile;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class StaffDirectoryPresenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_oidc_staff_api_excludes_pending_first_login_and_inactive_leavers(): void
    {
        config(['myapes.directory.source' => 'oidc']);

        $active = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->directoryIdentity('active-staff-subject')
            ->create([
                'name' => 'Active Staff',
                'email' => 'active.staff@example.test',
                'last_directory_seen_at' => now()->subDays(2),
                'staff_directory_inactive_at' => null,
            ]);
        StaffProfile::query()->create([
            'user_id' => $active->id,
            'job_title' => 'Coordinator',
            'team' => 'shelter-rescue',
        ]);

        $pending = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->create([
                'name' => 'Pending Staff',
                'email' => 'pending.staff@example.test',
                'identity_type' => User::IDENTITY_CLOUDRON_OIDC,
                'oidc_sub' => null,
            ]);
        StaffProfile::query()->create([
            'user_id' => $pending->id,
            'job_title' => 'Volunteer',
            'team' => 'shelter-rescue',
        ]);

        $inactive = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->directoryIdentity('inactive-staff-subject')
            ->create([
                'name' => 'Inactive Staff',
                'email' => 'inactive.staff@example.test',
                'last_directory_seen_at' => now()->subDays(45),
                'staff_directory_inactive_at' => now()->subDay(),
            ]);
        StaffProfile::query()->create([
            'user_id' => $inactive->id,
            'job_title' => 'Former',
            'team' => 'shelter-rescue',
        ]);

        $response = $this->asClient()->getJson('/api/v1/staff');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.name', 'Active Staff');
    }

    public function test_nightly_command_marks_stale_directory_staff_inactive_without_suspending(): void
    {
        $stale = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->directoryIdentity('stale-staff-subject')
            ->create([
                'last_directory_seen_at' => now()->subDays(31),
                'staff_directory_inactive_at' => null,
                'suspended_at' => null,
            ]);
        $fresh = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_STAFF)
            ->directoryIdentity('fresh-staff-subject')
            ->create([
                'last_directory_seen_at' => now()->subDays(3),
                'staff_directory_inactive_at' => null,
            ]);

        $exitCode = Artisan::call('myapes:mark-inactive-directory-staff');

        $this->assertSame(0, $exitCode);
        $stale->refresh();
        $fresh->refresh();
        $this->assertNotNull($stale->staff_directory_inactive_at);
        $this->assertNull($stale->suspended_at);
        $this->assertNull($fresh->staff_directory_inactive_at);
    }

    public function test_inactive_command_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events());
        $event = $events->first(
            static fn (object $candidate): bool => str_contains(
                (string) ($candidate->command ?? ''),
                'myapes:mark-inactive-directory-staff',
            ),
        );

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
    }

    private function asClient(): self
    {
        $this->app['auth']->forgetGuards();
        $client = ApiClient::query()->create([
            'name' => 'Staff presence client',
            'organisation' => 'apes-cic',
            'abilities' => [ApiAbilities::STAFF_READ],
        ]);

        return $this->withToken(
            $client->createToken('test', [ApiAbilities::STAFF_READ], now()->addDay())->plainTextToken,
        );
    }
}

<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Exceptions\DirectoryUnavailable;
use App\Services\DirectoryUserSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryUserSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_synchronisation_is_retired_for_oidc(): void
    {
        $this->expectException(DirectoryUnavailable::class);
        $this->expectExceptionMessage('Directory user synchronisation is not available in OIDC-only mode');

        app(DirectoryUserSynchronizer::class)->synchronize();
    }

    public function test_clear_directory_disabled_suspension_only_clears_that_reason(): void
    {
        $synchronizer = app(DirectoryUserSynchronizer::class);
        $directoryDisabled = User::factory()->directoryIdentity('returning-staff')->create([
            'suspended_at' => now()->subHour(),
            'suspension_reason' => DirectoryUserSynchronizer::SUSPENSION_REASON_DIRECTORY_DISABLED,
        ]);
        $adminSuspended = User::factory()->directoryIdentity('admin-suspended')->create([
            'suspended_at' => now()->subHour(),
            'suspension_reason' => 'Security review',
        ]);

        $this->assertTrue($synchronizer->clearDirectoryDisabledSuspension($directoryDisabled));
        $this->assertFalse($synchronizer->clearDirectoryDisabledSuspension($adminSuspended));

        $this->assertNull($directoryDisabled->suspended_at);
        $this->assertNull($directoryDisabled->suspension_reason);
        $this->assertNotNull($adminSuspended->suspended_at);
        $this->assertSame('Security review', $adminSuspended->suspension_reason);
    }

    public function test_suspended_directory_users_cannot_staff_login_via_oidc_session_gate(): void
    {
        $user = User::factory()
            ->directoryIdentity('oidc-suspended-login')
            ->create([
                'email' => 'suspended.login@example.test',
                'suspended_at' => now(),
                'suspension_reason' => DirectoryUserSynchronizer::SUSPENSION_REASON_DIRECTORY_DISABLED,
            ]);

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('public.login'));
        $this->assertGuest();
    }
}

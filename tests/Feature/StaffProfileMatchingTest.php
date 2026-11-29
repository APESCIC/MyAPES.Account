<?php

namespace Tests\Feature;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Notifications\ProfileLinkedNotification;
use App\Notifications\ProfileUnlinkedNotification;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Staff UI for profile match review, link and unlink (#958–#962).
 */
class StaffProfileMatchingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_match_queue_requires_manage_permission(): void
    {
        $volunteer = User::factory()->protectedRole(AuthorizationProfile::ROLE_VOLUNTEER)->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($volunteer)
            ->get(route('clients.match-suggestions.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('clients.match-suggestions.index'))
            ->assertOk();
    }

    public function test_staff_can_approve_and_reject_suggestions(): void
    {
        Notification::fake();

        $account = $this->authenticatingClient([], 'queue.account@example.com');
        $profile = $this->profileOnlyClient([], 'queue.profile@example.com');
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $suggestion = ProfileMatchSuggestion::query()->create([
            'account_user_id' => $account->id,
            'profile_user_id' => $profile->id,
            'score' => 55,
            'strength' => 'partial',
            'matched_fields' => ['postcode', 'last_name'],
            'status' => ProfileMatchSuggestion::STATUS_SUGGESTED,
        ]);

        $this->actingAs($staff)
            ->post(route('clients.match-suggestions.approve', $suggestion), [
                'reason' => 'Confirmed with client on the phone',
            ])
            ->assertRedirect(route('clients.match-suggestions.index'))
            ->assertSessionHas('status');

        $suggestion->refresh();
        $this->assertSame(ProfileMatchSuggestion::STATUS_APPROVED, $suggestion->status);
        $this->assertTrue(ProfileLink::query()->where('account_user_id', $account->id)->exists());

        $rejectPairAccount = $this->authenticatingClient([], 'reject.account@example.com');
        $rejectPairProfile = $this->profileOnlyClient([], 'reject.profile@example.com');
        $rejectSuggestion = ProfileMatchSuggestion::query()->create([
            'account_user_id' => $rejectPairAccount->id,
            'profile_user_id' => $rejectPairProfile->id,
            'score' => 40,
            'strength' => 'weak',
            'matched_fields' => ['first_name'],
            'status' => ProfileMatchSuggestion::STATUS_SUGGESTED,
        ]);

        $this->actingAs($staff)
            ->post(route('clients.match-suggestions.reject', $rejectSuggestion), [
                'reason' => 'Different household',
            ])
            ->assertRedirect(route('clients.match-suggestions.index'));

        $rejectSuggestion->refresh();
        $this->assertSame(ProfileMatchSuggestion::STATUS_REJECTED, $rejectSuggestion->status);
    }

    public function test_link_dialog_requires_manage_and_refuses_two_accounts(): void
    {
        $volunteer = User::factory()->protectedRole(AuthorizationProfile::ROLE_VOLUNTEER)->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $left = $this->authenticatingClient([], 'left.link@example.com');
        $right = $this->authenticatingClient([], 'right.link@example.com');

        $this->actingAs($volunteer)
            ->get(route('clients.link-profile', $left))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('clients.link-profile.store', $left), [
                'counterpart_id' => $right->id,
                'reason' => 'Should not work',
                'confirm_link' => '1',
            ])
            ->assertSessionHasErrors('counterpart_id');
    }

    public function test_staff_can_link_profile_and_receive_notification(): void
    {
        Notification::fake();

        $account = $this->authenticatingClient([
            'first_name' => 'Link',
            'last_name' => 'Account',
            'date_of_birth' => '1990-01-01',
            'address_line_1' => '',
            'postcode' => 'N1 1AA',
            'mobile_number' => '+447700900101',
        ], 'staff.link.account@example.com');

        $profile = $this->profileOnlyClient([
            'first_name' => 'Link',
            'last_name' => 'Profile',
            'date_of_birth' => '1988-02-02',
            'address_line_1' => '9 Canal Road',
            'postcode' => 'E2 8AA',
            'mobile_number' => '+447700900102',
        ], 'staff.link.profile@example.com');

        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->post(route('clients.link-profile.store', $account), [
                'counterpart_id' => $profile->id,
                'reason' => 'Same person confirmed',
                'confirm_link' => '1',
            ])
            ->assertRedirect(route('clients.show', ['client' => $account, 'tab' => 'account_management']));

        Notification::assertSentTo($account, ProfileLinkedNotification::class);
    }

    public function test_staff_can_unlink_within_thirty_days(): void
    {
        Notification::fake();

        $account = $this->authenticatingClient([], 'unlink.ui.account@example.com');
        $profile = $this->profileOnlyClient([], 'unlink.ui.profile@example.com');
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->post(route('clients.link-profile.store', $account), [
                'counterpart_id' => $profile->id,
                'reason' => 'Temporary link for test',
                'confirm_link' => '1',
            ]);

        $link = ProfileLink::query()->where('account_user_id', $account->id)->sole();

        $this->actingAs($staff)
            ->post(route('clients.unlink-profile', $account), [
                'profile_link_id' => $link->id,
                'reason' => 'Opened in error',
                'confirm_unlink' => '1',
            ])
            ->assertRedirect(route('clients.show', ['client' => $account, 'tab' => 'account_management']));

        Notification::assertSentTo($account, ProfileUnlinkedNotification::class);
        $this->assertNotNull($link->fresh()?->unlinked_at);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function authenticatingClient(array $profile, string $email): User
    {
        $profile += [
            'first_name' => 'Account',
            'last_name' => 'Holder',
            'date_of_birth' => '1990-01-01',
            'address_line_1' => '1 Street',
            'postcode' => 'N1 1AA',
            'mobile_number' => '+447700900001',
        ];

        $client = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'name' => trim($profile['first_name'].' '.$profile['last_name']),
            'email' => $email,
            'account_state' => User::ACCOUNT_STATE_ACTIVE,
            'identity_type' => User::IDENTITY_LOCAL,
        ]);
        $client->profile()->create([
            'first_name' => $profile['first_name'],
            'last_name' => $profile['last_name'],
            'date_of_birth' => $profile['date_of_birth'],
            'address_line_1' => $profile['address_line_1'],
            'town_city' => 'London',
            'postcode' => $profile['postcode'],
            'mobile_number' => $profile['mobile_number'],
            'phone' => $profile['mobile_number'],
        ]);

        return $client->fresh(['profile']);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function profileOnlyClient(array $profile, string $email): User
    {
        $profile += [
            'first_name' => 'Profile',
            'last_name' => 'Only',
            'date_of_birth' => '1985-06-15',
            'address_line_1' => '12 High Street',
            'postcode' => 'E1 6AN',
            'mobile_number' => '+447700900002',
        ];

        $client = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'name' => trim($profile['first_name'].' '.$profile['last_name']),
            'email' => $email,
            'account_state' => User::ACCOUNT_STATE_PROFILE_ONLY,
            'identity_type' => User::IDENTITY_LOCAL,
        ]);
        $client->profile()->create([
            'first_name' => $profile['first_name'],
            'last_name' => $profile['last_name'],
            'date_of_birth' => $profile['date_of_birth'],
            'address_line_1' => $profile['address_line_1'],
            'town_city' => 'London',
            'postcode' => $profile['postcode'],
            'mobile_number' => $profile['mobile_number'],
            'phone' => $profile['mobile_number'],
        ]);

        return $client->fresh(['profile']);
    }
}
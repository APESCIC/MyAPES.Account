<?php

namespace Tests\Feature;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use App\Services\ProfileLinkService;
use App\Services\ProfileUnlinkService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\SupportTicket;
use Tests\TestCase;

/**
 * Profile link and unlink engine (#960 / #961 foundation).
 */
class ProfileLinkServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProfileLinkService $links;

    private ProfileUnlinkService $unlinks;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->links = app(ProfileLinkService::class);
        $this->unlinks = app(ProfileUnlinkService::class);
    }

    public function test_link_merges_blank_account_profile_fields_and_suspends_profile(): void
    {
        $account = $this->authenticatingClient([
            'first_name' => 'Account',
            'last_name' => 'Holder',
            'date_of_birth' => '1990-01-01',
            'address_line_1' => '',
            'postcode' => '',
            'mobile_number' => '+447700900001',
        ], 'account.holder@example.com');

        $profile = $this->profileOnlyClient([
            'first_name' => 'Profile',
            'last_name' => 'Only',
            'date_of_birth' => '1985-06-15',
            'address_line_1' => '12 High Street',
            'postcode' => 'E1 6AN',
            'mobile_number' => '+447700900002',
        ], 'profile.only@example.com');

        $actor = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();

        $link = $this->links->link($account, $profile, $actor, 'staff_manual');

        $this->assertInstanceOf(ProfileLink::class, $link);
        $this->assertTrue($link->isOpen());
        $this->assertSame($account->id, $link->account_user_id);
        $this->assertSame($profile->id, $link->profile_user_id);

        $account->refresh()->load('profile');
        $profile->refresh();

        $this->assertSame('Account', $account->profile->first_name);
        $this->assertSame('Holder', $account->profile->last_name);
        $this->assertSame('1990-01-01', $account->profile->date_of_birth?->format('Y-m-d'));
        $this->assertSame('12 High Street', $account->profile->address_line_1);
        $this->assertSame('E1 6AN', $account->profile->postcode);
        $this->assertSame('+447700900001', $account->profile->mobile_number);

        $this->assertSame($account->id, $profile->linked_into_user_id);
        $this->assertNotNull($profile->suspended_at);
        $this->assertSame(User::ACCOUNT_STATE_PROFILE_ONLY, $profile->account_state);

        $this->assertTrue(AuditLog::query()->where('event', 'profile.linked')->exists());
    }

    public function test_unlink_restores_profile_fields_within_30_days(): void
    {
        $account = $this->authenticatingClient([
            'first_name' => 'Account',
            'last_name' => 'Holder',
            'date_of_birth' => '1990-01-01',
            'address_line_1' => '1 Account Lane',
            'postcode' => 'N1 1AA',
            'mobile_number' => '+447700900011',
        ], 'unlink.account@example.com');

        $profile = $this->profileOnlyClient([
            'first_name' => 'Linked',
            'last_name' => 'Profile',
            'date_of_birth' => '1988-02-02',
            'address_line_1' => '9 Canal Road',
            'postcode' => 'E2 8AA',
            'mobile_number' => '+447700900012',
        ], 'unlink.profile@example.com');

        $actor = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $link = $this->links->link($account, $profile, $actor, 'staff_manual');

        $restored = $this->unlinks->unlink($link, $actor, 'Raised in error');

        $this->assertNotNull($restored->unlinked_at);
        $this->assertSame('Raised in error', $restored->unlink_reason);
        $this->assertSame($actor->id, $restored->unlinked_by);

        $profile->refresh()->load('profile');
        $this->assertNull($profile->linked_into_user_id);
        $this->assertNull($profile->suspended_at);
        $this->assertSame('Linked', $profile->profile->first_name);
        $this->assertSame('Profile', $profile->profile->last_name);
        $this->assertSame('9 Canal Road', $profile->profile->address_line_1);
        $this->assertSame('E2 8AA', $profile->profile->postcode);

        $this->assertTrue(AuditLog::query()->where('event', 'profile.unlinked')->exists());
    }

    public function test_link_moves_owned_records_in_one_transaction_and_unlink_restores_them(): void
    {
        $account = $this->authenticatingClient([
            'first_name' => 'Account',
            'last_name' => 'Records',
            'date_of_birth' => '1990-01-01',
            'address_line_1' => '1 Account Lane',
            'postcode' => 'N1 1AA',
            'mobile_number' => '+447700900031',
        ], 'records.account@example.com');

        $profile = $this->profileOnlyClient([
            'first_name' => 'Profile',
            'last_name' => 'Records',
            'date_of_birth' => '1988-02-02',
            'address_line_1' => '9 Canal Road',
            'postcode' => 'E2 8AA',
            'mobile_number' => '+447700900032',
        ], 'records.profile@example.com');

        $ticket = SupportTicket::query()->create([
            'sub_core_key' => 'apes-cic',
            'user_id' => $profile->id,
            'service_area' => 'operations_facilities',
            'sub_category' => 'premises',
            'subject' => 'Profile ticket',
            'priority' => 'medium',
            'status' => 'open',
            'description' => 'Should move on link.',
        ]);

        $actor = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $link = $this->links->link($account, $profile, $actor, 'staff_manual');

        $ticket->refresh();
        $this->assertSame($account->id, $ticket->user_id);
        $this->assertSame([$ticket->id], $link->snapshot['records']['tickets'] ?? []);

        $this->unlinks->unlink($link, $actor, 'Restore records');
        $ticket->refresh();
        $this->assertSame($profile->id, $ticket->user_id);
    }

    public function test_refuses_to_link_two_authenticating_accounts(): void
    {
        $left = $this->authenticatingClient([
            'first_name' => 'Left',
            'last_name' => 'Account',
            'date_of_birth' => '1991-01-01',
            'address_line_1' => '1 Left Street',
            'postcode' => 'A1 1AA',
            'mobile_number' => '+447700900021',
        ], 'left.account@example.com');

        $right = $this->authenticatingClient([
            'first_name' => 'Right',
            'last_name' => 'Account',
            'date_of_birth' => '1992-02-02',
            'address_line_1' => '2 Right Street',
            'postcode' => 'B1 1BB',
            'mobile_number' => '+447700900022',
        ], 'right.account@example.com');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Cannot link two accounts');

        $this->links->link($left, $right, null, 'staff_manual');
    }

    /**
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     date_of_birth: string,
     *     address_line_1: string,
     *     postcode: string,
     *     mobile_number: string
     * }  $profile
     */
    private function authenticatingClient(array $profile, string $email): User
    {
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
            'address_line_1' => $profile['address_line_1'] !== '' ? $profile['address_line_1'] : null,
            'town_city' => 'London',
            'postcode' => $profile['postcode'] !== '' ? $profile['postcode'] : null,
            'mobile_number' => $profile['mobile_number'],
            'phone' => $profile['mobile_number'],
        ]);

        return $client->fresh(['profile']);
    }

    /**
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     date_of_birth: string,
     *     address_line_1: string,
     *     postcode: string,
     *     mobile_number: string
     * }  $profile
     */
    private function profileOnlyClient(array $profile, string $email): User
    {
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

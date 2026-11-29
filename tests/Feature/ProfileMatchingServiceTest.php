<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use App\Services\ProfileMatching\MatchCandidate;
use App\Services\ProfileMatchingService;
use App\Support\ProfileIdentityNormaliser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Profile matching service (#955).
 */
class ProfileMatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProfileMatchingService $matcher;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->matcher = app(ProfileMatchingService::class);
    }

    public function test_exact_match_on_dob_postcode_and_address_line_1(): void
    {
        $profile = $this->profileOnlyClient([
            'first_name' => 'Sam',
            'last_name' => 'Client',
            'date_of_birth' => '1990-03-14',
            'address_line_1' => '12 High Street',
            'postcode' => 'E1 6AN',
            'mobile_number' => '+447700900111',
        ], 'sam.client@example.com');

        $exact = $this->matcher->findExact([
            'date_of_birth' => '14/03/1990',
            'postcode' => 'e1 6an',
            'address_line_1' => '12 High Street',
        ]);

        $this->assertNotNull($exact);
        $this->assertTrue($exact->isExact());
        $this->assertSame($profile->id, $exact->user->id);
        $this->assertContains('date_of_birth', $exact->matchedFields);
        $this->assertContains('postcode', $exact->matchedFields);
        $this->assertContains('address_line_1', $exact->matchedFields);
    }

    public function test_partial_match_when_only_some_identity_fields_overlap(): void
    {
        $profile = $this->profileOnlyClient([
            'first_name' => 'Alex',
            'last_name' => 'River',
            'date_of_birth' => '1988-07-01',
            'address_line_1' => '9 Canal Road',
            'postcode' => 'N1 9AG',
            'mobile_number' => '+447700900222',
        ], 'alex.river@example.com');

        $partials = $this->matcher->findPartial([
            'first_name' => 'Alex',
            'last_name' => 'River',
            'date_of_birth' => '01/07/1988',
            'postcode' => 'SW1A 1AA',
            'address_line_1' => '1 Other Place',
            'email' => 'alex.river@example.com',
        ]);

        $this->assertCount(1, $partials);
        $candidate = $partials->first();
        $this->assertInstanceOf(MatchCandidate::class, $candidate);
        $this->assertTrue($candidate->isPartial());
        $this->assertSame($profile->id, $candidate->user->id);
        $this->assertContains('first_name', $candidate->matchedFields);
        $this->assertContains('last_name', $candidate->matchedFields);
        $this->assertContains('date_of_birth', $candidate->matchedFields);
        $this->assertContains('email', $candidate->matchedFields);
        $this->assertNotContains('postcode', $candidate->matchedFields);
    }

    public function test_no_match_when_identity_fields_differ(): void
    {
        $this->profileOnlyClient([
            'first_name' => 'Pat',
            'last_name' => 'Lane',
            'date_of_birth' => '1975-01-02',
            'address_line_1' => '3 Oak Avenue',
            'postcode' => 'B1 1AA',
            'mobile_number' => '+447700900333',
        ], 'pat.lane@example.com');

        $candidates = $this->matcher->findCandidates([
            'first_name' => 'Jamie',
            'last_name' => 'Other',
            'date_of_birth' => '15/09/2001',
            'postcode' => 'M1 1AE',
            'address_line_1' => '99 New Road',
            'email' => 'jamie.other@example.com',
            'mobile_number' => '+447700900999',
        ]);

        $this->assertTrue($candidates->isEmpty());
    }

    public function test_never_matches_a_record_that_already_has_an_account(): void
    {
        $active = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'active.match@example.com',
            'account_state' => User::ACCOUNT_STATE_ACTIVE,
        ]);
        $active->profile()->create([
            'first_name' => 'Active',
            'last_name' => 'Match',
            'date_of_birth' => '1992-05-20',
            'address_line_1' => '5 Bridge Street',
            'town_city' => 'London',
            'postcode' => 'E2 8AA',
            'mobile_number' => '+447700900444',
        ]);

        $invited = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'invited.match@example.com',
            'account_state' => User::ACCOUNT_STATE_INVITED,
        ]);
        $invited->profile()->create([
            'first_name' => 'Invited',
            'last_name' => 'Match',
            'date_of_birth' => '1992-05-20',
            'address_line_1' => '5 Bridge Street',
            'town_city' => 'London',
            'postcode' => 'E2 8AA',
            'mobile_number' => '+447700900445',
        ]);

        $candidates = $this->matcher->findCandidates([
            'date_of_birth' => '20/05/1992',
            'postcode' => 'E2 8AA',
            'address_line_1' => '5 Bridge Street',
            'email' => 'active.match@example.com',
        ]);

        $this->assertTrue($candidates->isEmpty());
        $this->assertNull($this->matcher->findExact([
            'date_of_birth' => '20/05/1992',
            'postcode' => 'E2 8AA',
            'address_line_1' => '5 Bridge Street',
        ]));
    }

    public function test_normaliser_collapses_postcode_and_address_variants(): void
    {
        $this->assertSame('E16AN', ProfileIdentityNormaliser::postcode('e1 6an'));
        $this->assertSame('12 high street', ProfileIdentityNormaliser::addressLine('  12  High-Street  '));
        $this->assertSame('1990-03-14', ProfileIdentityNormaliser::dateOfBirth('14/03/1990'));
        $this->assertSame('+447700900111', ProfileIdentityNormaliser::mobile('07700900111'));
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

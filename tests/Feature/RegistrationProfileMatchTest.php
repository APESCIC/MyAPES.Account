<?php

namespace Tests\Feature;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\ProfileMatchAttempt;
use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Http\Controllers\Auth\ProfileMatchController;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use App\Services\ProfileMatchAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Registration profile-match step (#956, #957).
 */
class RegistrationProfileMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_registration_redirects_to_profile_match_with_pending_session(): void
    {
        Notification::fake();

        $response = $this->postRegister();

        $response->assertRedirect(route('public.register.profile-match'));
        $this->assertTrue(session(ProfileMatchController::SESSION_PENDING) === true);
        $this->assertNotSame(true, session(ProfileMatchController::SESSION_COMPLETED));
    }

    public function test_exact_match_links_profile_and_shows_success_message(): void
    {
        Notification::fake();

        $profile = $this->profileOnlyClient([
            'first_name' => 'Sam',
            'last_name' => 'Client',
            'date_of_birth' => '1990-03-14',
            'address_line_1' => '12 High Street',
            'postcode' => 'E1 6AN',
            'mobile_number' => '+447700900111',
        ], 'sam.client@example.com');

        $this->postRegister();

        $account = User::query()->where('email', 'new.user@example.com')->first();
        $this->assertInstanceOf(User::class, $account);

        $response = $this->post(route('public.register.profile-match.submit'), [
            'date_of_birth' => '14/03/1990',
            'postcode' => 'E1 6AN',
            'address_line_1' => '12 High Street',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status', __('auth.register.profile_match.linked_success'));
        $this->assertTrue(session(ProfileMatchController::SESSION_COMPLETED) === true);

        $this->assertDatabaseHas('profile_links', [
            'account_user_id' => $account->id,
            'profile_user_id' => $profile->id,
        ]);
        $this->assertDatabaseHas('profile_match_attempts', [
            'account_user_id' => $account->id,
            'outcome' => ProfileMatchAttempt::OUTCOME_EXACT,
        ]);
        $this->assertSame(1, ProfileLink::query()->count());
    }

    public function test_no_match_uses_the_same_neutral_response_as_a_partial_wrong_answer(): void
    {
        Notification::fake();

        $neutral = __('auth.register.profile_match.neutral_result');

        $this->postRegister();

        $none = $this->post(route('public.register.profile-match.submit'), [
            'date_of_birth' => '01/01/2000',
            'postcode' => 'M1 1AE',
            'address_line_1' => '99 Nowhere Lane',
        ]);

        $none->assertRedirect(route('verification.notice'))->assertSessionHas('status', $neutral);

        $this->assertDatabaseHas('profile_match_attempts', [
            'outcome' => ProfileMatchAttempt::OUTCOME_NONE,
        ]);
    }

    public function test_partial_match_records_suggestion_and_neutral_flash(): void
    {
        Notification::fake();

        $profile = $this->profileOnlyClient([
            'first_name' => 'Alex',
            'last_name' => 'River',
            'date_of_birth' => '1988-07-01',
            'address_line_1' => '9 Canal Road',
            'postcode' => 'N1 9AG',
            'mobile_number' => '+447700900222',
        ], 'alex.river@example.com');

        $this->postRegister();
        $account = User::query()->where('email', 'new.user@example.com')->firstOrFail();

        $response = $this->post(route('public.register.profile-match.submit'), [
            'date_of_birth' => '01/07/1988',
            'postcode' => 'SW1A 1AA',
            'address_line_1' => '1 Other Place',
        ]);

        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', __('auth.register.profile_match.neutral_result'));

        $this->assertDatabaseHas('profile_match_suggestions', [
            'account_user_id' => $account->id,
            'profile_user_id' => $profile->id,
            'status' => ProfileMatchSuggestion::STATUS_SUGGESTED,
        ]);
        $this->assertDatabaseHas('profile_match_attempts', [
            'account_user_id' => $account->id,
            'outcome' => ProfileMatchAttempt::OUTCOME_PARTIAL,
        ]);
    }

    public function test_skip_records_attempt_and_completes_step(): void
    {
        Notification::fake();

        $this->postRegister();
        $account = User::query()->where('email', 'new.user@example.com')->firstOrFail();

        $response = $this->post(route('public.register.profile-match.skip'));

        $response->assertRedirect(route('verification.notice'));
        $this->assertTrue(session(ProfileMatchController::SESSION_COMPLETED) === true);

        $this->assertDatabaseHas('profile_match_attempts', [
            'account_user_id' => $account->id,
            'outcome' => ProfileMatchAttempt::OUTCOME_SKIPPED,
        ]);
    }

    public function test_sixth_attempt_is_rate_limited_with_neutral_message(): void
    {
        Notification::fake();

        $this->postRegister();
        $account = User::query()->where('email', 'new.user@example.com')->firstOrFail();
        $service = app(ProfileMatchAttemptService::class);
        $ipHash = $service->hashIp('127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            ProfileMatchAttempt::query()->create([
                'account_user_id' => $account->id,
                'ip_hash' => $ipHash,
                'outcome' => ProfileMatchAttempt::OUTCOME_NONE,
                'created_at' => now(),
            ]);
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post(route('public.register.profile-match.submit'), [
            'date_of_birth' => '14/03/1990',
            'postcode' => 'E1 6AN',
            'address_line_1' => '12 High Street',
        ]);

        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', __('auth.register.profile_match.neutral_result'));

        $this->assertDatabaseHas('profile_match_attempts', [
            'account_user_id' => $account->id,
            'outcome' => ProfileMatchAttempt::OUTCOME_RATE_LIMITED,
        ]);
    }

    public function test_attempt_logs_never_store_submitted_answers(): void
    {
        Notification::fake();

        $this->postRegister();
        $account = User::query()->where('email', 'new.user@example.com')->firstOrFail();

        $this->post(route('public.register.profile-match.submit'), [
            'date_of_birth' => '14/03/1990',
            'postcode' => 'E1 6AN',
            'address_line_1' => '12 High Street',
        ]);

        $columns = Schema::getColumnListing('profile_match_attempts');
        $this->assertSame(['id', 'account_user_id', 'ip_hash', 'outcome', 'created_at'], $columns);

        $attempt = ProfileMatchAttempt::query()->where('account_user_id', $account->id)->sole();
        $this->assertStringNotContainsString('High Street', json_encode($attempt->getAttributes(), JSON_THROW_ON_ERROR));
    }

    public function test_verification_notice_redirects_back_while_profile_match_pending(): void
    {
        Notification::fake();

        $this->postRegister();

        $this->get(route('verification.notice'))
            ->assertRedirect(route('public.register.profile-match'));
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

    /**
     * @param  array{username?: string, email?: string}  $overrides
     */
    private function postRegister(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('public.register.submit'), array_merge([
            'first_name' => 'New',
            'last_name' => 'User',
            'date_of_birth' => '10/05/1995',
            'username' => 'new.user',
            'email' => 'new.user@example.com',
            'password' => 'Correct-horse-42',
            'password_confirmation' => 'Correct-horse-42',
            'services' => ['apes-cic'],
            'registration_consent' => '1',
        ], $overrides));
    }
}
<?php

namespace Tests\Feature;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\ProfileMatchSuggestion;
use App\Core\Accounts\User;
use App\Core\Settings\AppSettings;
use App\Core\Settings\GeneralSettings;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Plugins\Tickets\GuestOpenTicketService;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Notifications\GuestOpenTicketConfirmNotification;
use Plugins\Tickets\Notifications\GuestOpenTicketWelcomeNotification;
use Tests\TestCase;

/**
 * Guest open-a-ticket form: account create, drafts, matching, spam, consent (#967–#973).
 */
class GuestOpenTicketFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        Notification::fake();
        RateLimiter::clear('guest-open-ticket:ip:127.0.0.1');
    }

    /**
     * @return array<string, mixed>
     */
    private function guestPayload(array $overrides = []): array
    {
        return array_merge([
            'service' => 'shelter-rescue',
            'service_area' => 'adoption',
            'subject' => 'Guest needs help',
            'priority' => 'medium',
            'description' => '<p>Please help with adoption.</p>',
            'first_name' => 'Jamie',
            'last_name' => 'Taylor',
            'date_of_birth' => '14/03/1990',
            'address_line_1' => '10 High Street',
            'town_city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'mobile_number' => '+447700900123',
            'email' => 'jamie.taylor@example.com',
            'registration_consent' => '1',
            '_form_started' => now()->subSeconds(5)->getTimestampMs(),
        ], $overrides);
    }

    public function test_guest_form_explains_that_a_public_account_will_be_created(): void
    {
        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSee('data-register-note', false)
            ->assertSeeText(__('tickets::public.register_note_body'))
            ->assertSeeText(__('tickets::public.ticket_heading'))
            ->assertSeeText(__('tickets::public.consent_account'))
            ->assertSeeText(__('tickets::public.guest_submit'));

        $member = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $this->actingAs($member)->get(route('tickets.public.index'))
            ->assertOk()
            ->assertDontSee('data-register-note', false)
            ->assertDontSeeText(__('tickets::public.guest_submit'));
    }

    public function test_guest_submit_creates_ticket_account_and_profile(): void
    {
        $this->post(route('tickets.public.store'), $this->guestPayload())
            ->assertRedirect(route('tickets.public.check-email'));

        $user = User::query()->where('email', 'jamie.taylor@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ACCOUNT_STATE_INVITED, $user->account_state);
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->registration_consented_at);
        $this->assertNotNull($user->registration_consent_policy_version);
        $this->assertNotNull($user->profile);
        $this->assertSame('Jamie', $user->profile->first_name);
        $this->assertSame('LS1 1AA', $user->profile->postcode);

        $ticket = SupportTicket::query()->where('subject', 'Guest needs help')->first();
        $this->assertNotNull($ticket);
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame('open', $ticket->status);

        Notification::assertSentTo($user, GuestOpenTicketWelcomeNotification::class, function (GuestOpenTicketWelcomeNotification $mail) use ($user): bool {
            $html = (string) $mail->toMail($user)->render();

            return str_contains(html_entity_decode($html, ENT_QUOTES | ENT_HTML5), $mail->temporaryPassword);
        });

        $awkward = '*Ab_c*d_&<e>';
        $html = (string) (new GuestOpenTicketWelcomeNotification($awkward, $ticket))->toMail($user)->render();
        $this->assertStringContainsString($awkward, html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
    }

    public function test_existing_email_creates_draft_with_identical_check_email_page(): void
    {
        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'jamie.taylor@example.com',
        ]);

        $this->post(route('tickets.public.store'), $this->guestPayload())
            ->assertRedirect(route('tickets.public.check-email'));

        $this->assertSame(1, User::query()->where('email', 'jamie.taylor@example.com')->count());

        $ticket = SupportTicket::query()->where('subject', 'Guest needs help')->first();
        $this->assertNotNull($ticket);
        $this->assertSame('draft', $ticket->status);
        $this->assertNull($ticket->user_id);
        $this->assertSame($holder->id, $ticket->pending_owner_user_id);

        Notification::assertSentTo($holder, GuestOpenTicketConfirmNotification::class);
        Notification::assertNotSentTo($holder, GuestOpenTicketWelcomeNotification::class);
    }

    public function test_holder_can_confirm_draft_after_sign_in(): void
    {
        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'jamie.taylor@example.com',
        ]);

        $this->post(route('tickets.public.store'), $this->guestPayload())->assertRedirect();

        $ticket = SupportTicket::query()->where('status', 'draft')->firstOrFail();
        $notification = Notification::sent($holder, GuestOpenTicketConfirmNotification::class)->first();
        $this->assertNotNull($notification);

        $this->actingAs($holder)
            ->get(route('tickets.public.confirm', [
                'ticket' => $ticket->id,
                'token' => $notification->plainToken,
            ]))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertSame($holder->id, $ticket->user_id);
        $this->assertNull($ticket->guest_confirm_token_hash);
    }

    public function test_exact_profile_match_links_without_enumeration(): void
    {
        $profileOnly = User::factory()->create([
            'account_state' => User::ACCOUNT_STATE_PROFILE_ONLY,
            'email' => 'profile-only@example.com',
        ]);
        $profileOnly->profile()->create([
            'first_name' => 'Sam',
            'last_name' => 'River',
            'date_of_birth' => '1990-03-14',
            'address_line_1' => '10 High Street',
            'postcode' => 'LS1 1AA',
            'town_city' => 'Leeds',
            'mobile_number' => '+447700900999',
            'phone' => '+447700900999',
        ]);

        $this->post(route('tickets.public.store'), $this->guestPayload([
            'email' => 'new.jamie@example.com',
            'first_name' => 'Jamie',
            'last_name' => 'Taylor',
            'date_of_birth' => '14/03/1990',
            'address_line_1' => '10 High Street',
            'postcode' => 'LS1 1AA',
        ]))->assertRedirect(route('tickets.public.check-email'));

        $account = User::query()->where('email', 'new.jamie@example.com')->firstOrFail();
        $this->assertTrue(
            ProfileLink::query()->where('account_user_id', $account->id)->where('profile_user_id', $profileOnly->id)->exists()
        );
        $this->assertSame($account->id, $profileOnly->fresh()->linked_into_user_id);
    }

    public function test_partial_match_creates_staff_review_item(): void
    {
        $profileOnly = User::factory()->create([
            'account_state' => User::ACCOUNT_STATE_PROFILE_ONLY,
            'email' => 'partial@example.com',
        ]);
        $profileOnly->profile()->create([
            'first_name' => 'Jamie',
            'last_name' => 'Other',
            'date_of_birth' => '1985-01-01',
            'address_line_1' => '99 Other Road',
            'postcode' => 'LS2 2BB',
            'town_city' => 'York',
            'mobile_number' => '+447700900888',
            'phone' => '+447700900888',
        ]);

        $this->post(route('tickets.public.store'), $this->guestPayload([
            'email' => 'partial.guest@example.com',
            'first_name' => 'Jamie',
            'last_name' => 'Taylor',
            'date_of_birth' => '14/03/1990',
            'address_line_1' => '10 High Street',
            'postcode' => 'LS1 1AA',
        ]))->assertRedirect();

        $account = User::query()->where('email', 'partial.guest@example.com')->firstOrFail();
        $this->assertTrue(
            ProfileMatchSuggestion::query()->where('account_user_id', $account->id)->exists()
        );
    }

    public function test_registration_closed_refuses_new_accounts(): void
    {
        app(AppSettings::class)->set(GeneralSettings::GROUP, ['registration_enabled' => false]);

        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSee('data-registration-closed', false)
            ->assertDontSee('data-public-open-ticket-form', false);

        $this->from(route('tickets.public.index'))
            ->post(route('tickets.public.store'), $this->guestPayload())
            ->assertRedirect(route('tickets.public.index'))
            ->assertSessionHasErrors('email');

        $this->assertNull(User::query()->where('email', 'jamie.taylor@example.com')->first());
    }

    public function test_consent_is_required(): void
    {
        $payload = $this->guestPayload();
        unset($payload['registration_consent']);

        $this->from(route('tickets.public.index'))
            ->post(route('tickets.public.store'), $payload)
            ->assertRedirect(route('tickets.public.index'))
            ->assertSessionHasErrors('registration_consent');
    }

    public function test_sixth_submission_from_one_ip_is_blocked(): void
    {
        for ($i = 0; $i < GuestOpenTicketService::RATE_MAX_PER_HOUR; $i++) {
            $this->post(route('tickets.public.store'), $this->guestPayload([
                'email' => "guest{$i}@example.com",
                'mobile_number' => '+4477009001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]))->assertRedirect(route('tickets.public.check-email'));
        }

        $this->from(route('tickets.public.index'))
            ->post(route('tickets.public.store'), $this->guestPayload([
                'email' => 'guest-blocked@example.com',
                'mobile_number' => '+447700900199',
            ]))
            ->assertRedirect(route('tickets.public.index'))
            ->assertSessionHasErrors('email');
    }

    public function test_honeypot_submission_is_refused(): void
    {
        config(['myapes.bot_protection.enabled' => true]);

        $this->from(route('tickets.public.index'))
            ->post(route('tickets.public.store'), $this->guestPayload([
                'website_url' => 'https://spam.example',
            ]))
            ->assertRedirect(route('tickets.public.index'));

        $this->assertNull(User::query()->where('email', 'jamie.taylor@example.com')->first());
    }

    public function test_flag_unclaimed_invited_accounts_command(): void
    {
        $user = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'account_state' => User::ACCOUNT_STATE_INVITED,
            'must_change_password' => true,
            'created_at' => now()->subDays(31),
        ]);

        $this->artisan('accounts:flag-unclaimed-invited')
            ->assertSuccessful();

        $this->assertNotNull($user->fresh()->invited_unclaimed_flagged_at);

        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $this->actingAs($admin)
            ->get(route('admin.public-accounts.index', ['status' => 'unclaimed_invited']))
            ->assertOk()
            ->assertSeeText($user->email);
    }

    public function test_prune_expired_guest_drafts(): void
    {
        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();
        $ticket = SupportTicket::query()->create([
            'sub_core_key' => 'shelter-rescue',
            'service_area' => 'adoption',
            'subject' => 'Expired draft',
            'priority' => 'medium',
            'description' => '<p>Old</p>',
            'status' => 'draft',
            'pending_owner_user_id' => $holder->id,
            'guest_confirm_expires_at' => now()->subDay(),
            'guest_confirm_token_hash' => hash('sha256', 'old'),
        ]);

        $this->artisan('tickets:prune-guest-drafts')->assertSuccessful();

        $this->assertNull(SupportTicket::query()->find($ticket->id));
    }
}

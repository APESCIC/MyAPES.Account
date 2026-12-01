<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Core\BotProtection\BotProtection;
use App\Core\Embed\EmbedSubmitToken;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Notifications\GuestTicketConfirmationNotification;
use Tests\TestCase;

/**
 * Embeddable guest open-a-ticket form (#682–#693).
 */
class TicketEmbedFormTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);

        $this->form = TicketEmbedForm::query()->create([
            'name' => 'APES website',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => ['apes-cic', 'shelter-rescue', 'pet-care-clinic'],
            'allowed_origins' => ['https://www.apes.org.uk', 'https://myapes-account.test'],
            'spam_score_threshold' => null,
            'confirmation_text' => null,
        ]);
    }

    public function test_open_a_ticket_is_the_guest_account_form_not_the_embed(): void
    {
        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSee('data-public-open-ticket-mode="form"', false)
            ->assertSee('data-public-open-ticket-form', false)
            ->assertSee('data-guest-sign-in-panel', false);
    }

    public function test_staff_cannot_use_the_embed_as_themselves(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $this->actingAs($staff)
            ->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertForbidden();
    }

    public function test_allowed_origin_can_mint_a_token_and_see_the_form(): void
    {
        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->getJson(route('tickets.embed.token', $this->form->public_key))
            ->assertOk()
            ->assertJsonStructure(['token', 'form_url', 'expires_in']);

        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSee('data-myapes-embed-form', false)
            ->assertSee('name="first_name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="registration_consent"', false)
            ->assertHeader('Content-Security-Policy')
            ->assertSee('https://www.apes.org.uk', false);
    }

    public function test_banned_origin_cannot_mint_a_token(): void
    {
        $this->withHeader('Origin', 'https://evil.example')
            ->getJson(route('tickets.embed.token', $this->form->public_key))
            ->assertForbidden();
    }

    public function test_guest_can_submit_and_verify_email(): void
    {
        Notification::fake();
        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $response = $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->post(route('tickets.embed.store', $this->form->public_key), $this->guestSubmission($token));

        $response->assertOk()->assertSeeText('Check your email');

        $ticket = SupportTicket::query()->first();
        $this->assertNotNull($ticket);
        $this->assertNull($ticket->user_id);
        $this->assertSame('Guest User', $ticket->guest_name);
        $this->assertSame('guest@example.com', $ticket->guest_email);
        $this->assertStringContainsString('Please call me about adoption.', (string) $ticket->description);
        $this->assertNull($ticket->guest_email_verified_at);
        $this->assertNull($ticket->staff_notified_at);

        Notification::assertSentOnDemand(GuestTicketConfirmationNotification::class);

        $plain = null;
        Notification::assertSentOnDemand(GuestTicketConfirmationNotification::class, function ($notification) use (&$plain) {
            $plain = $notification->verifyToken;

            return $notification->verifyToken !== null;
        });

        $matched = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'guest@example.com',
        ]);

        $this->get(route('tickets.embed.verify', ['token' => $plain]))
            ->assertOk()
            ->assertSeeText('Email confirmed');

        $ticket->refresh();
        $this->assertNotNull($ticket->guest_email_verified_at);
        $this->assertSame($matched->id, $ticket->user_id);
        $this->assertNotNull($ticket->staff_notified_at);
    }

    public function test_disabled_form_shows_inactive_message(): void
    {
        $this->form->forceFill([
            'is_active' => false,
            'status' => TicketEmbedForm::STATUS_PAUSED,
        ])->save();
        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));
    }

    public function test_admin_can_manage_embed_forms_and_non_admins_get_403(): void
    {
        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $public = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create();

        $this->actingAs($public)
            ->get(route('admin.tickets.embed-forms.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.tickets.embed-forms.index'))
            ->assertRedirect(route('admin.forms.index'));

        $this->actingAs($admin)
            ->post(route('admin.tickets.embed-forms.store'), [
                'name' => 'Shelter site',
                'is_active' => '1',
                'enabled_services' => ['shelter-rescue'],
                'allowed_origins_text' => "https://myapes-account.test\nhttps://www.apes.org.uk",
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ticket_embed_forms', ['name' => 'Shelter site']);
    }

    public function test_non_embed_pages_keep_frame_ancestors_self(): void
    {
        $policy = $this->get(route('public.login'))
            ->assertOk()
            ->headers
            ->get('Content-Security-Policy')
            ?? $this->get(route('public.login'))->headers->get('Content-Security-Policy-Report-Only');

        $this->assertNotNull($policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
    }

    public function test_loader_script_is_public(): void
    {
        $this->get(route('tickets.embed.loader'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('myapes-ticket-embed', false)
            ->assertSee('myapes-form-embed', false)
            ->assertSee('/embed/tickets/loader.js', false);
    }

    public function test_forms_loader_and_token_path_serve_a_ticket_form(): void
    {
        $this->get(route('embed.forms.loader'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('myapes-form-embed', false)
            ->assertSee('myapes-ticket-embed', false)
            ->assertSee('/embed/forms/loader.js', false)
            ->assertSee('/embed/tickets/loader.js', false);

        $minted = $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->getJson(route('embed.forms.token', $this->form->public_key))
            ->assertOk()
            ->assertJsonPath('form_url', route('embed.forms.show', ['publicKey' => $this->form->public_key]))
            ->assertJsonStructure(['token', 'form_url', 'expires_in']);

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $minted->json('token'),
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSee('name="first_name"', false)
            ->assertSee('name="date_of_birth"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="registration_consent"', false)
            ->assertSee('https://www.apes.org.uk', false);
    }

    public function test_forms_store_route_accepts_a_guest_submission(): void
    {
        Notification::fake();
        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->post(route('embed.forms.store', $this->form->public_key), $this->guestSubmission($token))
            ->assertOk()
            ->assertSeeText('Check your email');

        $this->assertDatabaseHas('support_tickets', [
            'guest_email' => 'guest@example.com',
            'guest_name' => 'Guest User',
            'embed_form_id' => $this->form->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function guestSubmission(string $token, array $overrides = []): array
    {
        return array_merge([
            'embed_token' => $token,
            'embed_submit_token' => EmbedSubmitToken::mint($this->form, 'https://www.apes.org.uk'),
            'parent_origin' => 'https://www.apes.org.uk',
            'first_name' => 'Guest',
            'last_name' => 'User',
            'date_of_birth' => '14/03/1990',
            'email' => 'guest@example.com',
            'mobile_number' => '+447700900123',
            'address_line_1' => '10 High Street',
            'town_city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'service' => 'shelter-rescue',
            'service_area' => 'adoption',
            'priority' => 'medium',
            'subject' => 'Need help',
            'description' => 'Please call me about adoption.',
            'registration_consent' => '1',
            BotProtection::HONEYPOT_FIELD => '',
            BotProtection::STARTED_FIELD => Crypt::encryptString((string) now()->subSeconds(5)->getTimestamp()),
        ], $overrides);
    }
}

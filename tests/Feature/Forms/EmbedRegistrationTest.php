<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Settings\AppSettings;
use App\Core\Settings\GeneralSettings;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Models\TicketEmbedVerification;
use Plugins\Tickets\Notifications\GuestOpenTicketWelcomeNotification;
use Plugins\Tickets\Notifications\GuestTicketConfirmationNotification;
use Plugins\Tickets\TicketsArea;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Embedded ticket forms create or link a Public Account after email confirmation (#1157).
 */
class EmbedRegistrationTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        Notification::fake();
        $this->form = $this->makeLiveEmbed();
    }

    public function test_confirmed_new_email_gets_an_invited_public_account_and_sign_in_details(): void
    {
        $this->showForm()->assertOk()->assertSee('data-register-note', false);

        $token = $this->submit();
        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertNull($ticket->user_id);

        $this->get(route('tickets.embed.verify', ['token' => $token]))
            ->assertOk()
            ->assertSee('data-embed-verified-login', false)
            ->assertSee(route('public.login'), false);

        $user = User::query()->where('email', 'guest@example.com')->firstOrFail();
        $this->assertSame(User::ACCOUNT_STATE_INVITED, $user->account_state);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('1990-03-14', $user->profile->date_of_birth->format('Y-m-d'));
        $this->assertSame('LS1 1AA', $user->profile->postcode);

        $ticket->refresh();
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertNotNull($ticket->staff_notified_at);
        Notification::assertSentTo($user, GuestOpenTicketWelcomeNotification::class);
        $this->assertNull(TicketEmbedVerification::query()->firstOrFail()->pending_profile);

        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $this->actingAs($admin)
            ->get(route(TicketsArea::forModule($ticket->sub_core_key)->showRouteName(), $ticket))
            ->assertOk()
            ->assertSeeText(__('tickets::ui.show.blade.embed_account_invited'))
            ->assertSee('data-embed-email-confirmation', false);
    }

    public function test_unconfirmed_email_does_not_create_an_account(): void
    {
        $token = $this->submit();

        $this->assertFalse(User::query()->where('email', 'guest@example.com')->exists());
        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertStringNotContainsString('LS1 1AA', (string) $ticket->description);

        $stored = (string) DB::table('ticket_embed_verifications')->value('pending_profile');
        $this->assertNotSame('', $stored);
        $this->assertStringNotContainsString('LS1 1AA', $stored);

        $this->travel(8)->days();
        $this->get(route('tickets.embed.verify', ['token' => $token]))->assertNotFound();
        $this->artisan('tickets:prune-guest-drafts')->assertSuccessful();

        $this->assertNull(TicketEmbedVerification::query()->firstOrFail()->pending_profile);
        $this->assertFalse(User::query()->where('email', 'guest@example.com')->exists());
    }

    public function test_existing_account_is_linked_after_confirmation_without_a_duplicate(): void
    {
        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'Guest@Example.com',
        ]);

        $token = $this->submit();
        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertNull($ticket->user_id);

        $this->get(route('tickets.embed.verify', ['token' => $token]))->assertOk();

        $this->assertSame($holder->id, $ticket->refresh()->user_id);
        $this->assertSame(1, User::query()->whereRaw('LOWER(email) = ?', ['guest@example.com'])->count());
        Notification::assertNotSentTo($holder, GuestOpenTicketWelcomeNotification::class);
    }

    public function test_staff_emails_are_refused_on_both_paths(): void
    {
        config(['myapes.accounts.staff_email_domains' => ['staff.example']]);
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create([
            'email' => 'worker@example.com',
        ]);

        foreach (['person@staff.example', $staff->email] as $email) {
            $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), ['email' => $email]))
                ->assertStatus(422)
                ->assertSee('href="#email"', false);

            $this->from(route('tickets.public.index'))
                ->post(route('tickets.public.store'), $this->embedPayload($this->form, $this->embedOrigin(), ['email' => $email]))
                ->assertRedirect(route('tickets.public.index'))
                ->assertSessionHasErrors('email');
        }

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_account_that_became_staff_before_confirmation_is_not_linked(): void
    {
        $token = $this->submit();
        User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create(['email' => 'guest@example.com']);

        $this->get(route('tickets.embed.verify', ['token' => $token]))->assertOk();

        $this->assertNull(SupportTicket::query()->firstOrFail()->user_id);
        $this->assertSame(1, User::query()->where('email', 'guest@example.com')->count());
    }

    public function test_closed_registration_keeps_the_guest_ticket_without_an_account(): void
    {
        app(AppSettings::class)->set(GeneralSettings::GROUP, ['registration_enabled' => false]);
        $this->showForm()->assertOk()->assertDontSee('data-register-note', false);

        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin()))
            ->assertOk()
            ->assertDontSee('data-embed-after-confirm', false);

        $this->get(route('tickets.embed.verify', ['token' => $this->lastToken()]))->assertOk();

        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertNull($ticket->user_id);
        $this->assertStringContainsString('LS1 1AA', (string) $ticket->description);
        $this->assertFalse(User::query()->where('email', 'guest@example.com')->exists());
    }

    public function test_submission_without_stored_details_stays_a_guest_ticket(): void
    {
        $token = $this->submit();
        TicketEmbedVerification::query()->update(['pending_profile' => null]);

        $this->get(route('tickets.embed.verify', ['token' => $token]))->assertOk();

        $this->assertNull(SupportTicket::query()->firstOrFail()->user_id);
        $this->assertFalse(User::query()->where('email', 'guest@example.com')->exists());
    }

    public function test_help_explains_registration_on_both_paths(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSeeText('We create a Public Account for you')
            ->assertSeeText('we create their Public Account, link the ticket to it and email their sign-in details');
    }

    private function showForm(): TestResponse
    {
        return $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => EmbedSessionToken::mint($this->form, $this->embedOrigin()),
                'parent_origin' => $this->embedOrigin(),
            ]));
    }

    private function submit(): string
    {
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin()))
            ->assertOk()
            ->assertSee('data-embed-after-confirm', false);

        return $this->lastToken();
    }

    private function lastToken(): string
    {
        $token = null;
        Notification::assertSentOnDemand(GuestTicketConfirmationNotification::class, function ($notification) use (&$token): bool {
            if ($notification->verifyToken !== null) {
                $token = $notification->verifyToken;
            }

            return $token !== null;
        });

        return (string) $token;
    }
}

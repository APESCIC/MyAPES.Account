<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Settings\AppSettings;
use App\Core\Settings\GeneralSettings;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Embed\GuestTicketCreator;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Models\TicketEmbedVerification;
use Plugins\Tickets\Notifications\GuestOpenTicketWelcomeNotification;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Consent, policy version and the privacy notice for embedded forms (#1012).
 */
class EmbedConsentPrivacyTest extends TestCase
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

    public function test_the_form_names_apes_cic_and_links_the_privacy_notice_in_a_new_tab(): void
    {
        $token = EmbedSessionToken::mint($this->form, $this->embedOrigin());

        $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk()
            ->assertSee('APES CIC', false)
            ->assertSee(__('tickets::embed.privacy_link'), false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee(__('tickets::embed.recaptcha_note'), false);
    }

    public function test_the_form_cannot_be_sent_without_consent(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin());
        unset($payload['registration_consent']);

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.consent'), false)
            ->assertSee('href="#registration_consent"', false);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_consent_policy_version_and_source_website_are_stored(): void
    {
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin()))
            ->assertOk();

        $ticket = SupportTicket::query()->first();
        $this->assertNotNull($ticket);
        $this->assertSame(GuestTicketCreator::CONSENT_METHOD, $ticket->guest_consent_method);
        $this->assertNotNull($ticket->guest_consented_at);
        $this->assertSame('2026-11', $ticket->guest_consent_policy_version);
        $this->assertSame($this->embedOrigin(), $ticket->embed_source_origin);
        $this->assertSame('www.apes.org.uk', $ticket->embed_source_website);
    }

    public function test_consent_covers_the_new_account_and_the_privacy_link_opens_the_notice(): void
    {
        $response = $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => EmbedSessionToken::mint($this->form, $this->embedOrigin()),
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk()
            ->assertSeeText(__('tickets::embed.consent_account_body'));

        $this->assertSame(1, preg_match('/<a href="([^"]+)" target="_blank" rel="noopener noreferrer">'.preg_quote(__('tickets::embed.privacy_link'), '/').'<\/a>/', (string) $response->getContent(), $link));
        $this->get(html_entity_decode($link[1]))->assertOk()->assertSee('data-privacy-embedded-forms', false);

        app(AppSettings::class)->set(GeneralSettings::GROUP, ['registration_enabled' => false]);
        $this->get(route('embed.forms.show', [
            'publicKey' => $this->form->public_key,
            'token' => EmbedSessionToken::mint($this->form, $this->embedOrigin()),
            'parent_origin' => $this->embedOrigin(),
        ]))
            ->assertOk()
            ->assertSeeText(__('tickets::embed.consent_body'))
            ->assertDontSeeText(__('tickets::embed.consent_account_body'));
    }

    public function test_account_creation_and_ticket_linking_are_audited_without_passwords(): void
    {
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin()))->assertOk();
        $this->travel(5)->minutes();
        $this->get(route('tickets.embed.verify', ['token' => $this->lastToken()]))->assertOk();

        $ticket = SupportTicket::query()->firstOrFail();
        $user = User::query()->where('email', 'guest@example.com')->firstOrFail();
        $this->assertSame('2026-11', $user->registration_consent_policy_version);
        $this->assertTrue($ticket->guest_consented_at->equalTo($user->registration_consented_at));

        $created = AuditLog::query()->where('event', 'auth.embed_account_created')->sole();
        $linked = AuditLog::query()->where('event', 'tickets.embed_linked')->sole();
        $expected = [
            'target_user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'embed_form_id' => $this->form->id,
            'consent_policy_version' => '2026-11',
        ];
        $this->assertEquals($expected, $created->context);
        $this->assertEquals($expected, $linked->context);

        $password = Notification::sent($user, GuestOpenTicketWelcomeNotification::class)->first()->temporaryPassword;
        $this->assertStringNotContainsString($password, AuditLog::query()->get()->toJson());

        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_SERVICE_USER)->create([
            'email' => 'holder@example.com',
        ]);
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), ['email' => $holder->email]))->assertOk();
        $this->get(route('tickets.embed.verify', ['token' => $this->lastToken()]))->assertOk();

        $this->assertSame(1, AuditLog::query()->where('event', 'auth.embed_account_created')->count());
        $this->assertSame($holder->id, AuditLog::query()->where('event', 'tickets.embed_linked')->latest('id')->firstOrFail()->context['target_user_id']);
    }

    public function test_the_privacy_notice_covers_forms_on_other_apes_websites(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('data-privacy-embedded-forms', false)
            ->assertSee(__('public.legal.privacy.blade.embedded_forms'), false)
            ->assertSee('other APES websites', false)
            ->assertSee('APES CIC', false)
            ->assertDontSee('Cloudron', false);
    }

    private function lastToken(): string
    {
        $verification = TicketEmbedVerification::query()->latest('id')->firstOrFail();
        $token = 'confirm'.$verification->id;
        $verification->forceFill(['token_hash' => hash('sha256', $token)])->save();

        return $token;
    }
}

<?php

namespace Tests\Feature\Forms;

use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Embed\GuestTicketCreator;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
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
        $token = \App\Core\Embed\EmbedSessionToken::mint($this->form, $this->embedOrigin());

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
}

<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Embed\EmbedPreviewToken;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Live embed preview (#1008). Nothing is saved, emailed or checked with reCAPTCHA.
 */
class FormEmbedPreviewTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Preview form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
            'confirmation_text' => 'Saved thanks',
            'consent_text' => 'Saved consent',
            'theme_skin' => 'glassy',
            'theme_mode' => 'match',
        ]);
    }

    public function test_preview_panel_offers_desktop_mobile_and_a_new_tab(): void
    {
        $admin = $this->administrator();
        $page = route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']);

        $this->actingAs($admin)
            ->get($page)
            ->assertOk()
            ->assertSee(__('admin.forms.embedding.preview_desktop'), false)
            ->assertSee(__('admin.forms.embedding.preview_mobile'), false)
            ->assertSee('data-preview-width="1280"', false)
            ->assertSee('data-preview-width="375"', false)
            ->assertSee('width: 1280px', false)
            ->assertSee('width: 375px', false)
            ->assertSee('overflow-x: hidden', false)
            ->assertSee(__('admin.forms.embedding.preview_open'), false)
            ->assertSee('target="_blank"', false)
            ->assertSee('data-preview-wording="confirmation_text"', false)
            ->assertSee('data-preview-wording="consent_text"', false);

        $sample = $this->actingAs($admin)
            ->get(route('admin.forms.embed-preview', $this->key()))
            ->assertOk()
            ->assertSee(__('admin.forms.embedding.sample_heading'), false)
            ->assertSee('sandbox="allow-scripts allow-forms"', false)
            ->assertSee('data-preview-width="1280"', false)
            ->assertSee('data-preview-width="375"', false)
            ->assertSee(__('tickets::embed.preview_banner'), false);

        $this->assertStringNotContainsString('allow-same-origin', (string) $sample->getContent());
        $this->assertFrameAncestorsSelfOnly($sample->headers->get('Content-Security-Policy')
            ?? $sample->headers->get('Content-Security-Policy-Report-Only'));

        $this->actingAs(User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create())
            ->get(route('admin.forms.embed-preview', $this->key()))
            ->assertForbidden();
    }

    public function test_submitting_in_preview_creates_no_ticket_account_or_email(): void
    {
        Notification::fake();
        $users = User::query()->count();
        $token = EmbedPreviewToken::mint($this->embed->public_key);

        $this->post(route('embed.forms.preview.store', $this->embed->public_key), [
            'preview_token' => $token,
            'first_name' => 'Preview',
            'last_name' => 'Guest',
            'email' => 'preview-guest@example.com',
            'subject' => 'Should not be saved',
            'description' => 'Nothing is sent.',
            'confirmation_text' => 'Unsaved thanks',
            'registration_consent' => '1',
        ])
            ->assertOk()
            ->assertSeeText(__('tickets::embed.preview_banner'))
            ->assertSeeText(__('tickets::embed.preview_received_body'))
            ->assertSeeText('Unsaved thanks')
            ->assertDontSee('recaptcha', false);

        $this->assertSame(0, SupportTicket::query()->count());
        $this->assertSame($users, User::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'preview-guest@example.com']);
        Notification::assertNothingSent();

        $this->embed->refresh();
        $this->assertSame('Saved thanks', $this->embed->confirmation_text);
    }

    public function test_preview_reflects_unsaved_theme_and_wording_and_cannot_be_framed_outside(): void
    {
        $token = EmbedPreviewToken::mint($this->embed->public_key);

        $preview = $this->get(route('embed.forms.preview', [
            'publicKey' => $this->embed->public_key,
            'preview_token' => $token,
            'theme_mode' => 'dark',
            'theme' => 'dark',
            'confirmation_text' => 'Unsaved thanks',
            'consent_text' => 'Unsaved consent line',
        ]));

        $preview->assertOk()
            ->assertSee('data-skin="glassy"', false)
            ->assertSee('data-theme="dark"', false)
            ->assertSee('data-embed-preview-banner', false)
            ->assertSeeText('Unsaved thanks')
            ->assertSeeText('Unsaved consent line')
            ->assertSeeText(__('tickets::embed.preview_banner'))
            ->assertDontSee('recaptcha', false);

        $this->assertFrameAncestorsSelfOnly($preview->headers->get('Content-Security-Policy')
            ?? $preview->headers->get('Content-Security-Policy-Report-Only'));

        $this->embed->refresh();
        $this->assertSame('match', $this->embed->theme_mode);
        $this->assertSame('Saved thanks', $this->embed->confirmation_text);
        $this->assertSame('Saved consent', $this->embed->consent_text);
        $this->assertSame(0, SupportTicket::query()->count());

        $this->get(route('embed.forms.preview', $this->embed->public_key))->assertForbidden();
    }

    private function assertFrameAncestorsSelfOnly(?string $policy): void
    {
        $this->assertNotNull($policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $this->assertStringNotContainsString('https://www.apes.org.uk', $policy);
    }

    private function key(): string
    {
        return 'tickets.embed.'.$this->embed->id;
    }

    private function administrator(): User
    {
        return User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
    }
}

<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\BotProtection\RecaptchaVerifier;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Per-form spam and privacy settings (#995).
 */
class FormSpamPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->form = TicketEmbedForm::query()->create([
            'name' => 'Threshold test',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => ['apes-cic'],
            'allowed_origins' => ['https://www.apes.org.uk'],
            'spam_score_threshold' => 0.5,
        ]);
    }

    public function test_spam_tab_update_changes_threshold_for_embed_only(): void
    {
        $key = 'tickets.embed.'.$this->form->id;

        $this->actingAs($this->admin)
            ->put(route('admin.forms.spam.update', $key), [
                'spam_score_threshold' => '0.72',
                'honeypot_enabled' => '1',
                'min_fill_enabled' => '1',
            ])
            ->assertRedirect(route('admin.forms.show', ['form' => $key, 'tab' => 'spam']));

        $this->form->refresh();
        $this->assertSame(0.72, $this->form->spam_score_threshold);

        $request = Request::create('/', 'POST');
        $request->attributes->set('bot_protection.threshold_override', $this->form->spam_score_threshold);

        app()->instance('request', $request);

        $this->assertSame(0.72, app(RecaptchaVerifier::class)->threshold('ticket_embed'));
    }

    public function test_privacy_tab_never_shows_secret_fields(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.embed.'.$this->form->id, 'tab' => 'spam']))
            ->assertOk()
            ->assertDontSee('RECAPTCHA_SECRET', false)
            ->assertDontSee('secret_key', false);
    }

    public function test_privacy_update_stores_policy_version_on_form(): void
    {
        $key = 'tickets.embed.'.$this->form->id;

        $this->actingAs($this->admin)
            ->put(route('admin.forms.privacy.update', $key), [
                'consent_text' => 'I agree to the privacy notice.',
                'privacy_notice_url' => 'https://example.com/privacy',
                'policy_version' => '2026-11',
            ])
            ->assertRedirect();

        $this->form->refresh();
        $this->assertSame('2026-11', $this->form->policy_version);
        $this->assertSame('I agree to the privacy notice.', $this->form->consent_text);
    }
}
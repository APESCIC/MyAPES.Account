<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\BotProtection\BotProtection;
use App\Core\BotProtection\RecaptchaVerifier;
use App\Notifications\EmbedSubmissionBurstNotification;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Honeypot, timing, reCAPTCHA, throttles and the refusal alert (#1011).
 */
class EmbedSpamProtectionTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => true]);
        Notification::fake();
        $this->form = $this->makeLiveEmbed(['spam_score_threshold' => 0.9]);
    }

    public function test_a_honeypot_submission_is_refused(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::HONEYPOT_FIELD => 'https://spam.example',
        ]);

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('public.bot_protection.rejected'), false);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_a_too_fast_submission_is_refused(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::STARTED_FIELD => Crypt::encryptString((string) now()->getTimestamp()),
        ]);

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('public.bot_protection.too_fast'), false);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_a_low_recaptcha_score_is_refused(): void
    {
        $this->configureRecaptcha();
        Http::fake([
            RecaptchaVerifier::VERIFY_URL => Http::response($this->google(0.1)),
        ]);

        $payload = $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::TOKEN_FIELD => 'browser-token',
        ]);

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('public.bot_protection.low_score'), false);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_the_per_ip_and_per_form_throttles_block_the_next_submission(): void
    {
        config([
            'myapes.bot_protection.enabled' => false,
            'myapes.embed.ip_attempts' => 1,
            'myapes.embed.form_attempts' => 20,
            'myapes.embed.daily_cap' => 20,
        ]);

        $first = $this->embedPayload($this->form, $this->embedOrigin(), ['email' => 'one@example.com']);
        $this->postEmbed($this->form, $first)->assertOk();

        $second = $this->embedPayload($this->form, $this->embedOrigin(), ['email' => 'two@example.com']);
        $this->postEmbed($this->form, $second)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.throttled'), false);

        config([
            'myapes.embed.ip_attempts' => 20,
            'myapes.embed.form_attempts' => 1,
        ]);
        $other = $this->makeLiveEmbed(['name' => 'Second form']);
        $fromOne = $this->embedPayload($other, $this->embedOrigin(), ['email' => 'three@example.com']);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
        $this->postEmbed($other, $fromOne)->assertOk();

        $fromTwo = $this->embedPayload($other, $this->embedOrigin(), ['email' => 'four@example.com']);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11']);
        $this->postEmbed($other, $fromTwo)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.throttled'), false);
    }

    public function test_the_daily_cap_blocks_the_next_submission(): void
    {
        config([
            'myapes.bot_protection.enabled' => false,
            'myapes.embed.ip_attempts' => 20,
            'myapes.embed.form_attempts' => 20,
            'myapes.embed.daily_cap' => 1,
        ]);

        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), [
            'email' => 'day-one@example.com',
        ]))->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20']);
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), [
            'email' => 'day-two@example.com',
        ]))->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.daily_cap'), false);

        $this->assertSame(1, SupportTicket::query()->where('embed_form_id', $this->form->id)->count());
    }

    public function test_google_being_unreachable_uses_the_fallback_and_is_logged(): void
    {
        $this->configureRecaptcha();
        Http::fake(static fn () => throw new ConnectionException('Operation timed out'));
        Log::spy();

        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::TOKEN_FIELD => 'browser-token',
        ]))->assertOk();

        $this->assertSame(1, SupportTicket::query()->count());
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message, array $context): bool => ($context['form'] ?? null) === BotProtection::TICKET_EMBED
                && ($context['reason'] ?? null) === 'unreachable',
        );
    }

    public function test_a_burst_of_refused_submissions_alerts_administrators_once(): void
    {
        config(['myapes.embed.burst_refusals' => 2]);
        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();

        $refused = $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::HONEYPOT_FIELD => 'https://spam.example',
        ]);
        $this->postEmbed($this->form, $refused)->assertStatus(422);
        $again = $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::HONEYPOT_FIELD => 'https://spam.example',
            'email' => 'second@example.com',
        ]);
        $this->postEmbed($this->form, $again)->assertStatus(422);
        $this->postEmbed($this->form, $this->embedPayload($this->form, $this->embedOrigin(), [
            BotProtection::HONEYPOT_FIELD => 'https://spam.example',
            'email' => 'third@example.com',
        ]))->assertStatus(422);

        Notification::assertSentToTimes($admin, EmbedSubmissionBurstNotification::class, 1);
        Notification::assertSentTo($admin, EmbedSubmissionBurstNotification::class, function (EmbedSubmissionBurstNotification $notification) use ($admin): bool {
            $mail = $notification->toMail($admin);
            $text = $mail->subject.' '.implode(' ', $mail->introLines);

            return ! str_contains($text, $this->form->public_key)
                && ! str_contains($text, (string) $this->form->signing_secret);
        });
    }

    private function configureRecaptcha(): void
    {
        config([
            'app-settings.env.RECAPTCHA_SITE_KEY' => 'site-key-for-tests',
            'app-settings.env.RECAPTCHA_SECRET_KEY' => 'not-a-real-recaptcha-secret',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function google(float $score): array
    {
        return [
            'success' => true,
            'score' => $score,
            'action' => BotProtection::TICKET_EMBED,
            'hostname' => (string) parse_url((string) config('app.url'), PHP_URL_HOST),
            'challenge_ts' => now()->toIso8601String(),
        ];
    }
}

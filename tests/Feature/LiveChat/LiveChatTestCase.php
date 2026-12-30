<?php

namespace Tests\Feature\LiveChat;

use App\Core\Accounts\User;
use App\Core\Embed\EmbedSubmitToken;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Plugins\LiveChat\Support\LiveChatSettings;
use Tests\TestCase;

abstract class LiveChatTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        RateLimiter::clear('live-chat:ip:127.0.0.1');
    }

    protected function admin(): User
    {
        return User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    protected function staff(): User
    {
        return User::factory()->accessLevel(User::ROLE_STAFF)->create();
    }

    protected function installation(): ModuleInstallation
    {
        return ModuleInstallation::query()
            ->where('sub_core_key', 'apes-cic')
            ->where('module_key', 'live-chat')
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function saveSettings(array $overrides = []): void
    {
        $settings = app(LiveChatSettings::class)->current();
        $settings->fill(array_merge([
            'widget_enabled' => true,
            'welcome_message' => 'Hello. How can we help you today?',
            'offline_message' => 'We are away just now. Leave a message and we will reply when we are back.',
            'allowed_origins' => ['https://www.apes.org.uk'],
            'retention_months' => 12,
        ], $overrides))->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function startVisitorChat(array $payload = [], string $origin = 'https://www.apes.org.uk'): TestResponse
    {
        $settings = app(LiveChatSettings::class)->current();

        return $this->postJson('/embed/chat/conversations', array_merge([
            'name' => 'Test Visitor',
            'email' => 'visitor@example.test',
        ], $payload, [
            'embed_submit_token' => EmbedSubmitToken::mint($settings, $origin),
        ]), [
            'Origin' => $origin,
        ]);
    }
}

<?php

namespace Tests\Feature\LiveChat;

use App\Core\Embed\EmbedSubmitToken;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Support\LiveChatSettings;
use ReflectionMethod;

class LiveChatEmbedSecurityTest extends LiveChatTestCase
{
    public function test_a_missing_submit_token_is_refused(): void
    {
        $this->saveSettings();

        $this->postJson('/embed/chat/conversations', [
            'message' => 'Hello',
        ], ['Origin' => 'https://www.apes.org.uk'])
            ->assertStatus(422);

        $this->assertSame(0, LiveChatConversation::query()->count());
    }

    public function test_chat_posts_are_outside_session_csrf(): void
    {
        $middleware = app(ValidateCsrfToken::class);
        $method = new ReflectionMethod($middleware, 'inExceptArray');

        $chat = Request::create('/embed/chat/conversations', 'POST');

        $this->assertTrue($method->invoke($middleware, $chat));
    }

    public function test_the_widget_mints_a_submit_token_without_session_csrf(): void
    {
        $this->saveSettings();

        $this->get('/embed/chat?parent_origin='.urlencode('https://www.apes.org.uk'))
            ->assertOk()
            ->assertSee('name="embed_submit_token"', false)
            ->assertDontSee('name="csrf-token"', false);

        $this->get('/embed/chat/loader.js')
            ->assertOk()
            ->assertSee("credentials: 'omit'", false);
    }

    public function test_chat_start_accepts_parent_origin_when_the_iframe_is_same_origin(): void
    {
        $this->saveSettings();
        $settings = app(LiveChatSettings::class)->current();
        $parent = 'https://www.apes.org.uk';
        $token = EmbedSubmitToken::mint($settings, $parent);
        $appOrigin = rtrim((string) config('app.url'), '/');

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Iframe Guest',
            'email' => 'iframe@example.test',
            'message' => 'Hello from the iframe',
            'parent_origin' => $parent,
            'embed_submit_token' => $token,
        ], ['Origin' => $appOrigin])
            ->assertCreated();

        $this->assertSame(1, LiveChatConversation::query()->count());
    }

    public function test_a_throttled_start_does_not_consume_the_submit_token(): void
    {
        $this->saveSettings();

        for ($index = 0; $index < 8; $index++) {
            $this->startVisitorChat(['message' => 'Message '.$index])->assertCreated();
        }

        $settings = app(LiveChatSettings::class)->current();
        $token = EmbedSubmitToken::mint($settings, 'https://www.apes.org.uk');

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Throttle Guest',
            'email' => 'throttle@example.test',
            'message' => 'Rate limited',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])
            ->assertStatus(429);

        RateLimiter::clear('live-chat:ip:127.0.0.1');

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Throttle Guest',
            'email' => 'throttle@example.test',
            'message' => 'Retry after throttle',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])
            ->assertCreated();

        $this->assertSame(9, LiveChatConversation::query()->count());
    }

    public function test_a_replayed_submit_token_is_refused(): void
    {
        $this->saveSettings();
        $settings = app(LiveChatSettings::class)->current();
        $token = EmbedSubmitToken::mint($settings, 'https://www.apes.org.uk');

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Replay Guest',
            'email' => 'replay@example.test',
            'message' => 'First message',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Replay Guest',
            'email' => 'replay@example.test',
            'message' => 'Replay',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])->assertStatus(422);

        $this->assertSame(1, LiveChatConversation::query()->count());
    }
}
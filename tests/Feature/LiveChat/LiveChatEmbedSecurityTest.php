<?php

namespace Tests\Feature\LiveChat;

use App\Core\Embed\EmbedSubmitToken;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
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

    public function test_a_replayed_submit_token_is_refused(): void
    {
        $this->saveSettings();
        $settings = app(LiveChatSettings::class)->current();
        $token = EmbedSubmitToken::mint($settings, 'https://www.apes.org.uk');

        $this->postJson('/embed/chat/conversations', [
            'message' => 'First message',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();

        $this->postJson('/embed/chat/conversations', [
            'message' => 'Replay',
            'embed_submit_token' => $token,
        ], ['Origin' => 'https://www.apes.org.uk'])->assertStatus(422);

        $this->assertSame(1, LiveChatConversation::query()->count());
    }
}
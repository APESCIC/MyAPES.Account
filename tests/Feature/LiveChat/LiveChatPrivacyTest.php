<?php

namespace Tests\Feature\LiveChat;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Support\LiveChatSpamGuard;

class LiveChatPrivacyTest extends LiveChatTestCase
{
    public function test_widget_messages_are_rate_limited(): void
    {
        $this->saveSettings();
        RateLimiter::clear('live-chat:ip:127.0.0.1');

        for ($i = 0; $i < LiveChatSpamGuard::MAX_PER_MINUTE; $i++) {
            $this->postJson('/embed/chat/conversations', [
                'name' => 'Alex Visitor',
                'email' => 'alex@example.test',
                'message' => 'Message '.$i,
            ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();
        }

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'One too many',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertStatus(429);
    }

    public function test_transcripts_older_than_the_retention_period_are_deleted_automatically(): void
    {
        $this->saveSettings(['retention_months' => 12]);

        $old = LiveChatConversation::query()->create([
            'public_id' => 'lc_oldconversation00000001',
            'visitor_token_hash' => hash('sha256', 'old-token'),
            'status' => LiveChatConversation::STATUS_CLOSED,
            'visitor_name' => 'Old Visitor',
            'visitor_email' => 'old@example.test',
            'last_message_at' => now()->subMonths(13),
        ]);
        $old->messages()->create([
            'author_type' => 'visitor',
            'visibility' => 'public',
            'body' => 'Old transcript',
        ]);

        $recent = LiveChatConversation::query()->create([
            'public_id' => 'lc_recentconversation000001',
            'visitor_token_hash' => hash('sha256', 'recent-token'),
            'status' => LiveChatConversation::STATUS_OPEN,
            'visitor_name' => 'Recent Visitor',
            'visitor_email' => 'recent@example.test',
            'last_message_at' => now()->subMonths(2),
        ]);

        $this->artisan('live-chat:prune-transcripts')->assertSuccessful();

        $this->assertDatabaseMissing('live_chat_conversations', ['id' => $old->id]);
        $this->assertDatabaseHas('live_chat_conversations', ['id' => $recent->id]);
        $this->assertDatabaseMissing('live_chat_messages', ['body' => 'Old transcript']);
    }

    public function test_the_widget_links_to_the_privacy_notice(): void
    {
        $this->saveSettings();

        $this->get('/embed/chat', ['Referer' => 'https://www.apes.org.uk/help'])
            ->assertOk()
            ->assertSee(__('live_chat::ui.embed.privacy'), false)
            ->assertSee(url('/privacy'), false);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee(__('public.legal.privacy.blade.live_chat'), false);
    }

    public function test_chat_logs_do_not_contain_passwords_or_tokens(): void
    {
        $this->saveSettings();
        Log::spy();

        $started = $this->postJson('/embed/chat/conversations', [
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Please do not log this body.',
            'password' => 'should-not-be-logged',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();

        $token = (string) $started->json('token');
        $publicId = (string) $started->json('public_id');

        $this->postJson('/embed/chat/conversations/'.$publicId.'/messages', [
            'message' => 'Follow-up body',
        ], [
            'Origin' => 'https://www.apes.org.uk',
            'X-Live-Chat-Token' => $token,
        ])->assertCreated();

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) use ($token): bool {
            $encoded = json_encode($context) ?: '';

            return str_starts_with($message, 'live_chat.')
                && ! str_contains($encoded, $token)
                && ! str_contains($encoded, 'should-not-be-logged')
                && ! str_contains($encoded, 'Please do not log this body.')
                && ! str_contains($encoded, 'Follow-up body')
                && ! array_key_exists('token', $context)
                && ! array_key_exists('password', $context)
                && ! array_key_exists('body', $context);
        })->atLeast()->once();
    }
}

<?php

namespace Tests\Feature\LiveChat;

use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;

class LiveChatDeliveryTest extends LiveChatTestCase
{
    public function test_a_visitor_message_appears_for_the_agent_and_the_reverse(): void
    {
        $this->saveSettings();
        $staff = $this->staff();

        $started = $this->startVisitorChat([
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Hello from the website.',
        ])->assertCreated();

        $publicId = $started->json('public_id');
        $token = $started->json('token');
        $conversation = LiveChatConversation::query()->where('public_id', $publicId)->firstOrFail();

        $this->actingAs($staff)
            ->getJson('/live-chat/staff/conversations/'.$conversation->id.'/messages?after_id=0')
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'Hello from the website.');

        $this->actingAs($staff)
            ->postJson('/live-chat/staff/conversations/'.$conversation->id.'/replies', [
                'message' => 'Hello Alex, how can we help?',
            ])
            ->assertCreated();

        $this->getJson('/embed/chat/conversations/'.$publicId.'/messages?after_id=0', [
            'X-Live-Chat-Token' => $token,
        ])
            ->assertOk()
            ->assertJsonPath('messages.1.body', 'Hello Alex, how can we help?');
    }

    public function test_messages_stay_in_order_after_a_reconnect(): void
    {
        $this->saveSettings();
        $staff = $this->staff();

        $started = $this->startVisitorChat([
            'message' => 'First visitor message',
        ])->assertCreated();

        $publicId = $started->json('public_id');
        $token = $started->json('token');
        $firstId = (int) $started->json('messages.0.id');
        $conversation = LiveChatConversation::query()->where('public_id', $publicId)->firstOrFail();

        $this->postJson('/embed/chat/conversations/'.$publicId.'/messages', [
            'message' => 'Second visitor message',
        ], [
            'Origin' => 'https://www.apes.org.uk',
            'X-Live-Chat-Token' => $token,
        ])->assertCreated();

        $this->actingAs($staff)
            ->postJson('/live-chat/staff/conversations/'.$conversation->id.'/replies', [
                'message' => 'Agent reply',
            ])
            ->assertCreated();

        $replay = $this->getJson('/embed/chat/conversations/'.$publicId.'/messages?after_id='.$firstId, [
            'X-Live-Chat-Token' => $token,
        ])->assertOk();

        $this->assertSame(
            ['Second visitor message', 'Agent reply'],
            collect($replay->json('messages'))->pluck('body')->all(),
        );
        $this->assertSame(
            $replay->json('messages.0.id') < $replay->json('messages.1.id'),
            true,
        );
        $this->assertSame(3, LiveChatMessage::query()->count());
    }

    public function test_delivery_does_not_need_a_new_long_running_process(): void
    {
        $this->assertFileDoesNotExist(base_path('plugins/live-chat/src/Console/LiveChatListenCommand.php'));
        $this->assertStringNotContainsString('reverb', strtolower((string) file_get_contents(base_path('composer.json'))));
        $this->assertStringContainsString('setInterval(poll, 2000)', (string) file_get_contents(base_path('plugins/live-chat/resources/js/widget.js')));
        $this->assertStringContainsString("credentials: 'omit'", (string) file_get_contents(base_path('plugins/live-chat/resources/js/widget.js')));
    }

    public function test_the_embedding_website_is_stored_from_parent_origin(): void
    {
        $this->saveSettings();

        $this->startVisitorChat([
            'message' => 'Hello from the parent site.',
        ], 'https://www.apes.org.uk')->assertCreated();

        $conversation = LiveChatConversation::query()->firstOrFail();
        $this->assertSame('https://www.apes.org.uk', $conversation->source_origin);
    }
}

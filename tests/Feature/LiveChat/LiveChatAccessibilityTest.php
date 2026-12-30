<?php

namespace Tests\Feature\LiveChat;

use Plugins\LiveChat\Models\LiveChatConversation;

class LiveChatAccessibilityTest extends LiveChatTestCase
{
    public function test_widget_console_and_settings_use_labels_and_headings(): void
    {
        $this->saveSettings();

        $widget = $this->get('/embed/chat', ['Referer' => 'https://www.apes.org.uk/help'])
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-live-chat-embed', $widget);
        $this->assertStringContainsString('<h1>', $widget);
        $this->assertStringContainsString('for="live-chat-name"', $widget);
        $this->assertStringContainsString('for="live-chat-email"', $widget);
        $this->assertStringContainsString('for="live-chat-message"', $widget);
        $this->assertStringContainsString('aria-live="polite"', $widget);
        $this->assertStringContainsString('aria-hidden="true"', $widget);
        $this->assertStringContainsString(__('live_chat::ui.embed.privacy'), $widget);
        $this->assertDoesNotMatchRegularExpression('/overflow(?:-x|-y)?:\s*(auto|scroll)/i', $widget);

        $admin = $this->admin();
        $settings = $this->actingAs($admin)
            ->get(route('admin.live-chat.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-live-chat-admin', $settings);
        $this->assertStringContainsString('for="live-chat-welcome"', $settings);
        $this->assertStringContainsString('for="live-chat-offline"', $settings);
        $this->assertStringContainsString('for="live-chat-origins"', $settings);
        $this->assertStringContainsString('for="live-chat-retention"', $settings);
        $this->assertStringContainsString('for="hours-mon-open"', $settings);
        $this->assertStringContainsString('<legend>', $settings);
        $this->assertStringContainsString('id="live-chat-saved-heading"', $settings);
        $this->assertStringContainsString('id="live-chat-code-heading"', $settings);

        $staff = $this->staff();
        $this->actingAs($staff);
        $this->postJson('/embed/chat/conversations', [
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Hello from the website.',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();

        $conversation = LiveChatConversation::query()->firstOrFail();

        $queue = $this->actingAs($staff)
            ->get(route('live-chat.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-live-chat-console', $queue);
        $this->assertStringContainsString('aria-label="'.__('live_chat::ui.console.heading').'"', $queue);
        $this->assertStringContainsString('aria-current="page"', $queue);

        $chat = $this->actingAs($staff)
            ->get(route('live-chat.show', $conversation))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('for="live-chat-reply"', $chat);
        $this->assertStringContainsString('for="live-chat-note"', $chat);
        $this->assertStringContainsString('aria-live="polite"', $chat);
        $this->assertStringContainsString('<h1>', $chat);
    }
}

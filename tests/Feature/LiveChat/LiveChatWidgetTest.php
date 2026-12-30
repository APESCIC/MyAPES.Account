<?php

namespace Tests\Feature\LiveChat;

use Illuminate\Support\Carbon;

class LiveChatWidgetTest extends LiveChatTestCase
{
    public function test_the_widget_loads_on_an_allowed_website_from_one_script_tag(): void
    {
        $this->saveSettings(['allowed_origins' => ['https://www.apes.org.uk']]);

        $this->get('/embed/chat/loader.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('data-myapes-chat-launcher', false)
            ->assertSee('/embed/chat/config', false);

        $this->getJson('/embed/chat/config', ['Origin' => 'https://www.apes.org.uk'])
            ->assertOk()
            ->assertJson([
                'available' => true,
                'frame_url' => url('/embed/chat'),
                'launcher_label' => 'Chat with us',
            ]);

        $this->get('/embed/chat', ['Referer' => 'https://www.apes.org.uk/help'])
            ->assertOk()
            ->assertSee('data-live-chat-embed', false)
            ->assertSee('Hello. How can we help you today?', false)
            ->assertSee(__('live_chat::ui.embed.start'), false)
            ->assertSee('name="embed_submit_token"', false);
    }

    public function test_the_widget_does_not_load_on_a_website_that_is_not_allowed(): void
    {
        $this->saveSettings(['allowed_origins' => ['https://www.apes.org.uk']]);

        $this->getJson('/embed/chat/config', ['Origin' => 'https://evil.example'])
            ->assertForbidden()
            ->assertJson(['available' => false]);

        $this->get('/embed/chat', ['Origin' => 'https://evil.example'])
            ->assertForbidden()
            ->assertDontSee('data-live-chat-panel', false);
    }

    public function test_outside_opening_hours_the_widget_shows_the_offline_message(): void
    {
        $this->saveSettings([
            'allowed_origins' => ['https://www.apes.org.uk'],
            'offline_message' => 'We are closed until Monday morning.',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-30 20:00:00', 'Europe/London'));

        try {
            $this->getJson('/embed/chat/config', ['Origin' => 'https://www.apes.org.uk'])
                ->assertOk()
                ->assertJson([
                    'available' => true,
                    'open' => false,
                    'offline_message' => 'We are closed until Monday morning.',
                ]);

            $this->get('/embed/chat', ['Referer' => 'https://www.apes.org.uk/help'])
                ->assertOk()
                ->assertSee('We are closed until Monday morning.', false)
                ->assertDontSee(__('live_chat::ui.embed.start'), false);
        } finally {
            Carbon::setTestNow();
        }
    }
}

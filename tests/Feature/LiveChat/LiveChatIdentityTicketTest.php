<?php

namespace Tests\Feature\LiveChat;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\Notification;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;
use Plugins\LiveChat\Notifications\LiveChatTranscriptNotification;
use Plugins\Tickets\Models\SupportTicket;

class LiveChatIdentityTicketTest extends LiveChatTestCase
{
    public function test_a_signed_in_public_user_is_shown_to_the_agent_with_their_account(): void
    {
        $this->saveSettings();
        $member = User::factory()->accessLevel(User::ROLE_SERVICE_USER)->create([
            'name' => 'Morgan Member',
            'email' => 'morgan.member@example.test',
        ]);
        $staff = $this->staff();

        $this->actingAs($member)
            ->get('/embed/chat')
            ->assertOk()
            ->assertSee('Signed in as Morgan Member', false)
            ->assertDontSee(__('live_chat::ui.embed.name'), false);

        $this->actingAs($member)
            ->postJson('/embed/chat/conversations', [
                'message' => 'I am signed in.',
            ], ['Origin' => 'https://www.apes.org.uk'])
            ->assertCreated();

        $conversation = LiveChatConversation::query()->firstOrFail();
        $this->assertSame($member->id, $conversation->user_id);
        $this->assertSame('Morgan Member', $conversation->visitor_name);
        $this->assertSame('morgan.member@example.test', $conversation->visitor_email);

        $this->actingAs($staff)
            ->get(route('live-chat.show', $conversation))
            ->assertOk()
            ->assertSee('Morgan Member', false)
            ->assertSee('morgan.member@example.test', false)
            ->assertSee(__('live_chat::ui.console.account'), false);
    }

    public function test_a_guest_is_asked_for_the_details_set_in_settings(): void
    {
        $this->saveSettings([
            'ask_name' => true,
            'ask_email' => false,
        ]);

        $this->get('/embed/chat')
            ->assertOk()
            ->assertSee(__('live_chat::ui.embed.name'), false)
            ->assertDontSee(__('live_chat::ui.embed.email'), false)
            ->assertSee('name="name"', false)
            ->assertDontSee('name="email"', false);

        $this->saveSettings([
            'ask_name' => false,
            'ask_email' => true,
        ]);

        $this->get('/embed/chat')
            ->assertOk()
            ->assertDontSee(__('live_chat::ui.embed.name'), false)
            ->assertSee(__('live_chat::ui.embed.email'), false);
    }

    public function test_turn_into_ticket_creates_a_ticket_with_the_transcript(): void
    {
        $this->saveSettings();
        $staff = $this->staff();

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Please keep this transcript.',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();
        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->post(route('live-chat.notes', $conversation), [
                'message' => 'Internal note must stay off the ticket.',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('live-chat.ticket', $conversation))
            ->assertRedirect(route('live-chat.show', $conversation));

        $conversation->refresh();
        $this->assertNotNull($conversation->ticket_id);

        $ticket = SupportTicket::query()->findOrFail($conversation->ticket_id);
        $this->assertSame('alex@example.test', $ticket->guest_email);
        $this->assertStringContainsString('Please keep this transcript.', (string) $ticket->description);
        $this->assertStringNotContainsString('Internal note must stay off the ticket.', (string) $ticket->description);
    }

    public function test_the_transcript_email_is_sent_only_to_the_visitors_email(): void
    {
        Notification::fake();
        $this->saveSettings();
        $staff = $this->staff();
        User::factory()->accessLevel(User::ROLE_STAFF)->create([
            'email' => 'other.staff@example.test',
        ]);

        $this->postJson('/embed/chat/conversations', [
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Email this transcript.',
        ], ['Origin' => 'https://www.apes.org.uk'])->assertCreated();
        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->post(route('live-chat.notes', $conversation), [
                'message' => 'Secret staff note',
            ])
            ->assertRedirect();

        $this->actingAs($staff)
            ->post(route('live-chat.transcript', $conversation))
            ->assertRedirect(route('live-chat.show', $conversation));

        Notification::assertSentOnDemand(
            LiveChatTranscriptNotification::class,
            function (LiveChatTranscriptNotification $notification, array $channels, object $notifiable): bool {
                $mail = $notifiable->routes['mail'] ?? null;

                return $channels === ['mail'] && $mail === 'alex@example.test';
            },
        );
        Notification::assertSentOnDemandTimes(LiveChatTranscriptNotification::class, 1);
        $this->assertSame(0, LiveChatMessage::query()->where('visibility', LiveChatMessage::VISIBILITY_INTERNAL)->where('body', 'like', '%transcript%')->count());
    }
}

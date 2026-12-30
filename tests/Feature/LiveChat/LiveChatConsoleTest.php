<?php

namespace Tests\Feature\LiveChat;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\Notification;
use Plugins\LiveChat\LiveChatAbilities;
use Plugins\LiveChat\Models\LiveChatAgentPresence;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;
use Plugins\LiveChat\Models\LiveChatSavedReply;
use Plugins\LiveChat\Notifications\LiveChatWaitingNotification;

class LiveChatConsoleTest extends LiveChatTestCase
{
    public function test_staff_with_the_chat_permission_see_waiting_chats_and_can_reply(): void
    {
        $this->saveSettings();
        $staff = $this->staff();
        $this->actingAs($staff);
        $this->assertTrue($staff->can(LiveChatAbilities::ANSWER));

        $this->startVisitorChat([
            'name' => 'Alex Visitor',
            'email' => 'alex@example.test',
            'message' => 'Hello from the website.',
        ])->assertCreated();

        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->get(route('live-chat.index'))
            ->assertOk()
            ->assertSee('Alex Visitor', false)
            ->assertSee(__('live_chat::ui.console.waiting'), false);

        $this->actingAs($staff)
            ->post(route('live-chat.replies', $conversation), [
                'message' => 'Hello Alex, how can we help?',
            ])
            ->assertRedirect(route('live-chat.show', $conversation));

        $this->assertSame(LiveChatConversation::STATUS_OPEN, $conversation->fresh()->status);
        $this->assertSame($staff->id, $conversation->fresh()->assigned_to);
    }

    public function test_assign_close_and_internal_notes_work_and_visitors_never_see_notes(): void
    {
        $this->saveSettings();
        $staff = $this->staff();

        $started = $this->startVisitorChat([
            'name' => 'Alex Visitor',
            'message' => 'Hello from the website.',
        ])->assertCreated();

        $publicId = $started->json('public_id');
        $token = $started->json('token');
        $conversation = LiveChatConversation::query()->where('public_id', $publicId)->firstOrFail();

        $this->actingAs($staff)
            ->post(route('live-chat.assign', $conversation))
            ->assertRedirect(route('live-chat.show', $conversation));
        $this->assertSame($staff->id, $conversation->fresh()->assigned_to);

        $this->actingAs($staff)
            ->post(route('live-chat.notes', $conversation), [
                'message' => 'Internal: check the booking.',
            ])
            ->assertRedirect(route('live-chat.show', $conversation));

        $this->actingAs($staff)
            ->get(route('live-chat.show', $conversation))
            ->assertOk()
            ->assertSee('Internal: check the booking.', false);

        $visitor = $this->getJson('/embed/chat/conversations/'.$publicId.'/messages?after_id=0', [
            'X-Live-Chat-Token' => $token,
        ])->assertOk();

        $this->assertSame(
            ['Hello from the website.'],
            collect($visitor->json('messages'))->pluck('body')->all(),
        );
        $this->assertSame(
            LiveChatMessage::VISIBILITY_INTERNAL,
            LiveChatMessage::query()->where('body', 'Internal: check the booking.')->value('visibility'),
        );

        $this->actingAs($staff)
            ->post(route('live-chat.close', $conversation))
            ->assertRedirect(route('live-chat.index', ['queue' => 'all']));
        $this->assertSame(LiveChatConversation::STATUS_CLOSED, $conversation->fresh()->status);
    }

    public function test_staff_are_notified_of_a_new_waiting_chat(): void
    {
        Notification::fake();
        $this->saveSettings();
        $staff = $this->staff();
        LiveChatAgentPresence::query()->create([
            'user_id' => $staff->id,
            'online' => true,
        ]);

        $this->startVisitorChat([
            'name' => 'Alex Visitor',
            'message' => 'Hello from the website.',
        ])->assertCreated();

        Notification::assertSentTo($staff, LiveChatWaitingNotification::class);
    }

    public function test_offline_staff_do_not_receive_waiting_chat_alerts(): void
    {
        Notification::fake();
        $this->saveSettings();
        $staff = $this->staff();
        LiveChatAgentPresence::query()->create([
            'user_id' => $staff->id,
            'online' => false,
        ]);

        $this->startVisitorChat([
            'message' => 'Hello from the website.',
        ])->assertCreated();

        Notification::assertNotSentTo($staff, LiveChatWaitingNotification::class);
    }

    public function test_users_without_the_chat_permission_cannot_open_the_console(): void
    {
        $member = User::factory()->accessLevel(User::ROLE_SERVICE_USER)->create();

        $this->actingAs($member)->get(route('live-chat.index'))->assertForbidden();
    }

    public function test_saved_replies_can_be_added_in_admin_and_used_from_the_console(): void
    {
        $this->saveSettings();
        $admin = $this->admin();
        $staff = $this->staff();

        $this->actingAs($admin)->post(route('admin.live-chat.saved-replies.store'), [
            'title' => 'Thanks for waiting',
            'body' => 'Thanks for waiting. How can we help?',
        ])->assertRedirect(route('admin.live-chat.index'));

        $this->assertSame(1, LiveChatSavedReply::query()->count());

        $this->startVisitorChat([
            'message' => 'Hello from the website.',
        ])->assertCreated();
        $conversation = LiveChatConversation::query()->firstOrFail();

        $this->actingAs($staff)
            ->get(route('live-chat.show', $conversation))
            ->assertOk()
            ->assertSee('Thanks for waiting', false);
    }
}

<?php

namespace Plugins\LiveChat\Notifications;

use App\Core\Mail\Concerns\BuildsBrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Plugins\LiveChat\Models\LiveChatConversation;

class LiveChatWaitingNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail;
    use Queueable;

    public function __construct(private readonly LiveChatConversation $conversation)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->visitorLabel();

        return $this->brandedMail()
            ->markdown('mail.brand.notification')
            ->greeting(__('mail.brand.greeting', ['name' => $notifiable->name ?? '']))
            ->subject(__('live_chat::ui.mail.waiting_subject'))
            ->line(__('live_chat::ui.mail.waiting_body', ['name' => $name]))
            ->action(__('live_chat::ui.mail.waiting_action'), route('live-chat.show', $this->conversation));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'live_chat_waiting',
            'module' => 'live-chat',
            'title' => __('live_chat::ui.mail.waiting_subject'),
            'updated_by' => $this->visitorLabel(),
            'url' => route('live-chat.show', $this->conversation),
        ];
    }

    private function visitorLabel(): string
    {
        $name = trim((string) $this->conversation->visitor_name);

        return $name !== '' ? $name : __('live_chat::ui.console.visitor');
    }
}

<?php

namespace App\Notifications;

use App\Core\Mail\Concerns\BuildsBrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One alert when an embedded form refuses a burst of submissions (#1011).
 * The message names the form id only: no public key, secret or submission text.
 */
class EmbedSubmissionBurstNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail;
    use Queueable;

    public function __construct(
        private readonly int $formId,
        private readonly int $refusals,
        private readonly string $reviewUrl,
    ) {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->brandedMail()
            ->subject(__('tickets::embed.alert.subject'))
            ->greeting(__('tickets::embed.alert.greeting', ['name' => $this->recipientName($notifiable)]))
            ->line(__('tickets::embed.alert.line', [
                'count' => $this->refusals,
                'id' => $this->formId,
            ]))
            ->line(__('tickets::embed.alert.safe'))
            ->action(__('tickets::embed.alert.action'), $this->reviewUrl)
            ->markdown('mail.brand.notification');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'embed_submission_burst',
            'form_id' => $this->formId,
            'refusals' => $this->refusals,
            'url' => $this->reviewUrl,
        ];
    }
}

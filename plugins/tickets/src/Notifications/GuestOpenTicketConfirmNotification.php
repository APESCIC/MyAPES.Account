<?php

namespace Plugins\Tickets\Notifications;

use App\Core\Mail\Concerns\BuildsBrandedMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Plugins\Tickets\Models\SupportTicket;

/**
 * Ask an existing account holder to sign in and confirm a draft guest ticket (#968).
 */
class GuestOpenTicketConfirmNotification extends Notification
{
    use BuildsBrandedMail;

    public function __construct(
        public readonly SupportTicket $ticket,
        public readonly string $plainToken,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reference = '#'.$this->ticket->id;
        $url = route('tickets.public.confirm', [
            'ticket' => $this->ticket->id,
            'token' => $this->plainToken,
        ]);

        return $this->brandedMail()
            ->subject(__('tickets::public.mail.confirm.subject', ['reference' => $reference]))
            ->markdown('tickets::mail.guest-open-ticket-confirm', [
                'name' => $this->recipientName($notifiable),
                'reference' => $reference,
                'subject' => $this->ticket->subject,
                'confirmUrl' => $url,
                'expiresDays' => 7,
            ]);
    }
}

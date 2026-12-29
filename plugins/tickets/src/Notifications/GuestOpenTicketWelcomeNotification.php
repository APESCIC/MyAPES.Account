<?php

namespace Plugins\Tickets\Notifications;

use App\Core\Mail\Concerns\BuildsBrandedMail;
use App\Core\Settings\SecuritySettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Plugins\Tickets\Models\SupportTicket;

/**
 * Welcome email with ticket reference and temporary sign-in details (#970).
 * Sent synchronously so the temporary password is never serialised onto the queue.
 */
class GuestOpenTicketWelcomeNotification extends Notification
{
    use BuildsBrandedMail;

    public function __construct(
        #[\SensitiveParameter]
        public readonly string $temporaryPassword,
        public readonly SupportTicket $ticket,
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
        $username = is_string($notifiable->username) && $notifiable->username !== ''
            ? $notifiable->username
            : (string) $notifiable->email;
        $reference = '#'.$this->ticket->id;

        return $this->brandedMail()
            ->subject(__('tickets::public.mail.welcome.subject', ['reference' => $reference]))
            ->markdown('tickets::mail.guest-open-ticket-welcome', [
                'name' => $this->recipientName($notifiable),
                'username' => $username,
                'temporaryPassword' => implode('', array_map(
                    static fn (string $character): string => '&#'.mb_ord($character).';',
                    mb_str_split($this->temporaryPassword),
                )),
                'ttlHours' => app(SecuritySettings::class)->temporaryPasswordTtlHours(),
                'reference' => $reference,
                'loginUrl' => route('public.login'),
                'supportContact' => config('mail.support_address', 'communications@myapes.me.uk'),
                'privacyUrl' => route('privacy'),
            ]);
    }
}

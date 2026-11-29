<?php

namespace App\Notifications;

use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\User;
use App\Core\Mail\Concerns\BuildsBrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifies the account holder when staff link a profile record (#962).
 */
class ProfileLinkedNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail;
    use Queueable;

    public function __construct(
        private readonly User $profile,
        private readonly ?User $actor,
        private readonly ProfileLink $link,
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
        return $this->brandedMail()
            ->subject(__('mail.profile.linked.subject'))
            ->markdown('mail.profile-linked', [
                'name' => $this->recipientName($notifiable),
                'profileName' => $this->profile->name,
                'linkedAt' => $this->link->linked_at,
                'contactUrl' => route('public.login'),
            ]);
    }
}
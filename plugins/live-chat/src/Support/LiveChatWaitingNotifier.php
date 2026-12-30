<?php

namespace Plugins\LiveChat\Support;

use App\Core\Accounts\User;
use Plugins\LiveChat\LiveChatAbilities;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Notifications\LiveChatWaitingNotification;

final class LiveChatWaitingNotifier
{
    public function notify(LiveChatConversation $conversation): void
    {
        User::query()
            ->eligibleStaff()
            ->withAuthorizationPermission(LiveChatAbilities::ANSWER)
            ->get()
            ->each(fn (User $recipient) => $recipient->notify(new LiveChatWaitingNotification($conversation)));
    }
}

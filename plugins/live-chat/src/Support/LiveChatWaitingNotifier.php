<?php

namespace Plugins\LiveChat\Support;

use App\Core\Accounts\User;
use Plugins\LiveChat\LiveChatAbilities;
use Plugins\LiveChat\Models\LiveChatAgentPresence;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Notifications\LiveChatWaitingNotification;

final class LiveChatWaitingNotifier
{
    public function notify(LiveChatConversation $conversation): void
    {
        $onlineIds = LiveChatAgentPresence::query()
            ->where('online', true)
            ->pluck('user_id');

        User::query()
            ->eligibleStaff()
            ->withAuthorizationPermission(LiveChatAbilities::ANSWER)
            ->whereIn('id', $onlineIds)
            ->get()
            ->each(fn (User $recipient) => $recipient->notify(new LiveChatWaitingNotification($conversation)));
    }
}

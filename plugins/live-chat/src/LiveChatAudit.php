<?php

namespace Plugins\LiveChat;

use App\Core\Accounts\User;
use App\Services\AuditLogger;
use Plugins\LiveChat\Models\LiveChatSetting;

final class LiveChatAudit
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function settings(string $action, LiveChatSetting $settings, ?User $actor, array $context = []): void
    {
        $this->audit->record('live_chat.settings.'.$action, $actor, $settings, $context);
    }
}

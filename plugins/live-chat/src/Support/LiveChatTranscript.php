<?php

namespace Plugins\LiveChat\Support;

use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;

final class LiveChatTranscript
{
    public function publicText(LiveChatConversation $conversation): string
    {
        $lines = [];
        $messages = $conversation->messages()
            ->where('visibility', LiveChatMessage::VISIBILITY_PUBLIC)
            ->orderBy('id')
            ->get();

        foreach ($messages as $message) {
            $who = $message->author_type === 'agent'
                ? __('live_chat::ui.console.agent')
                : ($conversation->visitor_name ?: __('live_chat::ui.console.visitor'));
            $lines[] = $who.': '.$message->body;
        }

        return implode("\n", $lines);
    }
}

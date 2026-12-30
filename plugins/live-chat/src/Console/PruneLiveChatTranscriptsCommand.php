<?php

namespace Plugins\LiveChat\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Support\LiveChatSettings;

class PruneLiveChatTranscriptsCommand extends Command
{
    protected $signature = 'live-chat:prune-transcripts';

    protected $description = 'Delete live chat transcripts older than the retention period';

    public function handle(LiveChatSettings $settings): int
    {
        if (! Schema::hasTable('live_chat_conversations')) {
            $this->info('Live chat tables are not installed.');

            return self::SUCCESS;
        }

        $months = max(1, (int) $settings->current()->retention_months);
        $threshold = now()->subMonths($months);

        $deleted = LiveChatConversation::query()
            ->where(function ($query) use ($threshold): void {
                $query->where('last_message_at', '<', $threshold)
                    ->orWhere(function ($inner) use ($threshold): void {
                        $inner->whereNull('last_message_at')
                            ->where('created_at', '<', $threshold);
                    });
            })
            ->delete();

        $this->info("Deleted {$deleted} live chat transcript(s) older than {$months} months.");

        return self::SUCCESS;
    }
}

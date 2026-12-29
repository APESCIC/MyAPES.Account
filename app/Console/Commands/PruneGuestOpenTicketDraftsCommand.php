<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Plugins\Tickets\Embed\GuestTicketCreator;
use Plugins\Tickets\GuestOpenTicketService;

class PruneGuestOpenTicketDraftsCommand extends Command
{
    protected $signature = 'tickets:prune-guest-drafts';

    protected $description = 'Delete expired guest open-a-ticket draft tickets (#968)';

    public function handle(GuestOpenTicketService $guestOpen, GuestTicketCreator $embedded): int
    {
        $deleted = $guestOpen->pruneExpiredDrafts();
        $this->info("Deleted {$deleted} expired guest draft ticket(s).");
        $cleared = $embedded->clearExpiredProfiles();
        $this->info("Cleared {$cleared} expired embedded profile detail(s).");

        return self::SUCCESS;
    }
}

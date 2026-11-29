<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Plugins\Tickets\GuestOpenTicketService;

class FlagUnclaimedInvitedAccountsCommand extends Command
{
    protected $signature = 'accounts:flag-unclaimed-invited';

    protected $description = 'Flag invited Public Accounts that have not signed in after 30 days (#972)';

    public function handle(GuestOpenTicketService $guestOpen): int
    {
        $flagged = $guestOpen->flagUnclaimedInvitedAccounts();
        $this->info("Flagged {$flagged} unclaimed invited account(s).");

        return self::SUCCESS;
    }
}

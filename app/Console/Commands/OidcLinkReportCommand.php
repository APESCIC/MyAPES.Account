<?php

namespace App\Console\Commands;

use App\Services\OidcLinkReport;
use Illuminate\Console\Command;

class OidcLinkReportCommand extends Command
{
    protected $signature = 'myapes:oidc-link-report';

    protected $description = 'Print OIDC account-link counts (linked, waiting, conflicts) without names';

    public function handle(OidcLinkReport $report): int
    {
        $counts = $report->counts();

        $this->table(
            ['Metric', 'Count'],
            [
                ['linked', $counts['linked']],
                ['waiting_first_login', $counts['waiting_first_login']],
                ['email_conflicts', $counts['email_conflicts']],
                ['subject_conflicts', $counts['subject_conflicts']],
            ],
        );

        return self::SUCCESS;
    }
}

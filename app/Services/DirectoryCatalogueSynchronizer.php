<?php

namespace App\Services;

use App\Core\Accounts\DirectorySyncRun;
use App\Exceptions\DirectoryUnavailable;

// Directory catalogue synchronisation retired in v0.86.0 (#1038).
// Past directory_sync_runs rows stay readable. Membership is applied on Staff sign-in.
class DirectoryCatalogueSynchronizer
{
    public function synchronize(
        string $source,
        ?string $queueJobUuid = null,
        ?int $queueAttempt = null,
    ): DirectorySyncRun {
        throw new DirectoryUnavailable(
            'Directory catalogue synchronisation is not available in OIDC-only mode (retired in v0.86.0, #1038).',
        );
    }
}

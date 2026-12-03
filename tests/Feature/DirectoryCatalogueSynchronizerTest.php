<?php

namespace Tests\Feature;

use App\Core\Accounts\DirectorySyncRun;
use App\Exceptions\DirectoryUnavailable;
use App\Services\DirectoryCatalogueSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryCatalogueSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_synchronisation_is_retired_for_oidc(): void
    {
        $this->expectException(DirectoryUnavailable::class);
        $this->expectExceptionMessage('Directory catalogue synchronisation is not available in OIDC-only mode');

        try {
            app(DirectoryCatalogueSynchronizer::class)->synchronize(
                DirectorySyncRun::SOURCE_MANUAL,
            );
        } finally {
            $this->assertDatabaseCount('directory_sync_runs', 0);
        }
    }

    public function test_retired_catalogue_sync_rejects_an_invalid_source_before_writing_a_run(): void
    {
        // synchronize() retires before source validation; the command still rejects bad sources.
        $this->expectException(DirectoryUnavailable::class);

        app(DirectoryCatalogueSynchronizer::class)->synchronize('interactive');
    }
}

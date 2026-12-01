<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OidcLinkReportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_prints_counts_without_names_or_emails(): void
    {
        User::factory()
            ->cloudronIdentity('linked-subject')
            ->create(['email' => 'linked@example.com']);
        User::factory()->create([
            'email' => 'waiting@example.com',
            'identity_type' => User::IDENTITY_CLOUDRON_OIDC,
            'oidc_sub' => null,
        ]);
        User::factory()->create([
            'email' => 'local-with-sub@example.com',
            'identity_type' => User::IDENTITY_LOCAL,
            'oidc_sub' => 'unsafe-local-subject',
            'password' => 'password',
        ]);

        $this->artisan('myapes:oidc-link-report')
            ->expectsTable(
                ['Metric', 'Count'],
                [
                    ['linked', 1],
                    ['waiting_first_login', 1],
                    ['email_conflicts', 0],
                    ['subject_conflicts', 1],
                ],
            )
            ->assertSuccessful()
            ->doesntExpectOutputToContain('linked@example.com')
            ->doesntExpectOutputToContain('waiting@example.com')
            ->doesntExpectOutputToContain('local-with-sub');
    }
}

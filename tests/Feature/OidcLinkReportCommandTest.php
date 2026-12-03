<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use App\Services\OidcLinkReport;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_report_counts_case_insensitive_email_conflicts(): void
    {
        // Bypass the User email mutator (always lowercases) so LOWER(email) can still
        // detect legacy case-variant duplicates under a case-sensitive unique index.
        $now = now();
        DB::table('users')->insert([
            [
                'name' => 'Conflict A',
                'email' => 'Same.Person@example.com',
                'identity_type' => User::IDENTITY_LOCAL,
                'oidc_sub' => null,
                'password' => bcrypt('password'),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Conflict B',
                'email' => 'same.person@example.com',
                'identity_type' => User::IDENTITY_CLOUDRON_OIDC,
                'oidc_sub' => null,
                'password' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
        User::factory()->create([
            'email' => 'unique@example.com',
            'identity_type' => User::IDENTITY_LOCAL,
            'password' => 'password',
        ]);

        $this->artisan('myapes:oidc-link-report')
            ->expectsTable(
                ['Metric', 'Count'],
                [
                    ['linked', 0],
                    ['waiting_first_login', 1],
                    ['email_conflicts', 1],
                    ['subject_conflicts', 0],
                ],
            )
            ->assertSuccessful()
            ->doesntExpectOutputToContain('same.person@example.com')
            ->doesntExpectOutputToContain('Same.Person@example.com');
    }

    public function test_conflict_queries_select_only_grouped_expressions(): void
    {
        $sql = [];

        DB::listen(static function (QueryExecuted $query) use (&$sql): void {
            $sql[] = $query->sql;
        });

        app(OidcLinkReport::class)->counts();

        $emailConflictSql = collect($sql)->first(
            static fn (string $statement): bool => str_contains(strtolower($statement), 'lower(email)')
                && str_contains(strtolower($statement), 'group by'),
        );
        $subjectConflictSql = collect($sql)->first(
            static fn (string $statement): bool => str_contains(strtolower($statement), 'oidc_sub')
                && str_contains(strtolower($statement), 'group by')
                && str_contains(strtolower($statement), 'having'),
        );

        $this->assertNotNull($emailConflictSql, 'Expected an email conflict GROUP BY query.');
        $this->assertNotNull($subjectConflictSql, 'Expected a subject conflict GROUP BY query.');
        $this->assertDoesNotMatchRegularExpression(
            '/select\s+\*/i',
            $emailConflictSql,
            'Email conflict query must not select * (ONLY_FULL_GROUP_BY).',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/select\s+\*/i',
            $subjectConflictSql,
            'Subject conflict query must not select * (ONLY_FULL_GROUP_BY).',
        );
        $this->assertMatchesRegularExpression(
            '/select\s+lower\(email\)/i',
            $emailConflictSql,
        );
    }
}

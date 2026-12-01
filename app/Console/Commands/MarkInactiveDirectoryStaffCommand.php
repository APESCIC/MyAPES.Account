<?php

namespace App\Console\Commands;

use App\Core\Accounts\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Mark directory-backed staff inactive for staff lists after 30 days without
 * a successful sign-in or session check. Does not suspend the account (#1027).
 */
class MarkInactiveDirectoryStaffCommand extends Command
{
    public const INACTIVITY_DAYS = 30;

    protected $signature = 'myapes:mark-inactive-directory-staff';

    protected $description = 'Mark directory staff inactive in staff lists after 30 days without a directory sighting';

    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'last_directory_seen_at')
            || ! Schema::hasColumn('users', 'staff_directory_inactive_at')) {
            $this->components->error('Directory presence columns are missing. Run migrations first.');

            return self::FAILURE;
        }

        $threshold = now()->subDays(self::INACTIVITY_DAYS);

        $marked = User::query()
            ->whereIn('identity_type', [
                User::IDENTITY_CLOUDRON_OIDC,
                User::IDENTITY_HYBRID,
            ])
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->whereNull('staff_directory_inactive_at')
            ->where(static function ($query) use ($threshold): void {
                $query->whereNull('last_directory_seen_at')
                    ->orWhere('last_directory_seen_at', '<', $threshold);
            })
            ->update([
                'staff_directory_inactive_at' => now(),
            ]);

        $this->components->info("Marked {$marked} directory staff account(s) inactive for staff lists.");

        return self::SUCCESS;
    }
}

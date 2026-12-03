<?php

namespace App\Services;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\DB;

/**
 * Read-only OIDC account-link counts for operators (no names or emails).
 */
class OidcLinkReport
{
    /**
     * @return array{
     *     linked: int,
     *     waiting_first_login: int,
     *     email_conflicts: int,
     *     subject_conflicts: int
     * }
     */
    public function counts(): array
    {
        $linked = User::query()
            ->where('identity_type', User::IDENTITY_CLOUDRON_OIDC)
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->count();

        $waitingFirstLogin = User::query()
            ->where('identity_type', User::IDENTITY_CLOUDRON_OIDC)
            ->where(static function ($query): void {
                $query->whereNull('oidc_sub')
                    ->orWhereRaw("TRIM(oidc_sub) = ''");
            })
            ->count();

        // Case-insensitive email groups that appear more than once (integrity).
        // Select only the grouped expression so MySQL ONLY_FULL_GROUP_BY accepts the query.
        $emailConflicts = DB::table('users')
            ->selectRaw('LOWER(email) as email_key')
            ->whereNotNull('email')
            ->whereRaw("TRIM(email) <> ''")
            ->groupByRaw('LOWER(email)')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        $localWithSubject = User::query()
            ->where('identity_type', User::IDENTITY_LOCAL)
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->count();

        $duplicateSubjects = DB::table('users')
            ->select('oidc_sub')
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->groupBy('oidc_sub')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        return [
            'linked' => $linked,
            'waiting_first_login' => $waitingFirstLogin,
            'email_conflicts' => $emailConflicts,
            'subject_conflicts' => $localWithSubject + $duplicateSubjects,
        ];
    }
}

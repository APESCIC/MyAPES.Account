<?php

namespace App\Http\Controllers\Concerns;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\ProfileLink;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\TotpTwoFactorService;
use App\Services\UserActivityTimeline;
use App\Services\UserProfileHubActions;
use App\Services\UserRecordsSummary;
use App\Support\DefaultJobRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

trait BuildsUserProfileHub
{
    /** @var list<string> */
    private const HUB_TABS = [
        'overview',
        'account_management',
        'account_profile',
        'records',
        'activity',
    ];

    /** @var array<string, string> */
    private const HUB_TAB_ALIASES = [
        'details' => 'account_profile',
        'access' => 'account_management',
    ];

    protected function resolveHubTab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'overview');
        $tab = self::HUB_TAB_ALIASES[$tab] ?? $tab;

        if (! in_array($tab, self::HUB_TABS, true)) {
            return 'overview';
        }

        return $tab;
    }

    /**
     * @return array<string, mixed>
     */
    protected function profileHubData(
        Request $request,
        User $managedUser,
        User $viewer,
        UserRecordsSummary $records,
        UserProfileHubActions $actions,
        UserActivityTimeline $timeline,
        TotpTwoFactorService $twoFactor,
        bool $isAdminHub = false,
    ): array {
        $tab = $this->resolveHubTab($request);
        $isOverview = $tab === 'overview';
        $isAccountManagement = $tab === 'account_management';
        $isRecords = $tab === 'records';
        $isActivity = $tab === 'activity';
        $listFilters = ($isRecords || $isActivity)
            ? $this->hubListFilters($request)
            : $this->emptyHubListFilters();

        return [
            'hubTab' => $tab,
            'hubTabs' => self::HUB_TABS,
            'hubIsProfileOnly' => $managedUser->isProfileOnly(),
            'hubListFilters' => $listFilters,
            'hubRecords' => $isRecords
                ? $records->forViewer(
                    $managedUser,
                    $viewer,
                    (int) $request->query('records_page', 1),
                    $listFilters,
                )
                : null,
            'hubModulesInUse' => $isOverview
                ? $records->modulesInUse($managedUser, $viewer)
                : [],
            'hubConsents' => $isOverview
                ? $records->contactConsents($managedUser)
                : null,
            'hubRecentDocuments' => $isOverview
                ? $records->recentDocuments($managedUser, $viewer)
                : null,
            'hubOrganisations' => $isOverview
                ? $managedUser->crmOrganisations()->orderBy('name')->get()
                : collect(),
            'hubOrganisationChoices' => $isOverview && (
                $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_MANAGE)
                || $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_CREATE)
            )
                ? \App\Core\Accounts\CrmOrganisation::query()->orderBy('name')->limit(100)->get(['id', 'name'])
                : collect(),
            'hubCanManageOrganisations' => $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_MANAGE)
                || $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_CREATE),
            'hubActions' => $isOverview
                ? $actions->forClient($managedUser, $viewer)
                : [],
            'hubActivity' => $isActivity
                ? $timeline->paginate(
                    $managedUser,
                    (int) $request->query('activity_page', 1),
                    $listFilters,
                )
                : null,
            'hubNotes' => $isOverview
                ? $managedUser->clientNotes()
                    ->with('author')
                    ->limit(50)
                    ->get()
                : collect(),
            'twoFactorEnabled' => ($isOverview || $isAccountManagement)
                && ($twoFactor->hasEnabledTwoFactor($managedUser)
                    || $twoFactor->hasPendingEnrolment($managedUser)),
            'hubLastSignInAt' => $isAccountManagement
                ? $this->hubLastSignInAt($managedUser)
                : null,
            'hubRoleLabels' => $isAccountManagement
                ? $this->hubRoleLabels($managedUser)
                : [],
            'hubCanManageAccess' => $this->hubViewerCanManageAccess($viewer, $managedUser),
            'hubCanManageProfileLinking' => $this->hubViewerCanManageProfileLinking($viewer, $managedUser),
            'hubOpenProfileLink' => $isAccountManagement
                ? $this->hubOpenProfileLink($managedUser)
                : null,
            'hubProfileLinkRoute' => $this->hubProfileLinkRouteName($managedUser, $isAdminHub),
            'hubProfileUnlinkRoute' => $this->hubProfileUnlinkRouteName($managedUser, $isAdminHub),
            'hubProfileLinkParam' => $isAdminHub ? 'user' : 'client',
            'hubCanViewDateOfBirth' => $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_SENSITIVE),
        ];
    }

    private function hubProfileLinkRouteName(User $managedUser, bool $isAdminHub): string
    {
        if (! $isAdminHub) {
            return 'clients.link-profile';
        }

        return $managedUser->isProfileOnly()
            ? 'admin.public-profiles.link-profile'
            : 'admin.public-accounts.link-profile';
    }

    private function hubProfileUnlinkRouteName(User $managedUser, bool $isAdminHub): string
    {
        if (! $isAdminHub) {
            return 'clients.unlink-profile';
        }

        return $managedUser->isProfileOnly()
            ? 'admin.public-profiles.unlink-profile'
            : 'admin.public-accounts.unlink-profile';
    }

    /**
     * @return array{module: string, from: ?Carbon, to: ?Carbon}
     */
    private function hubListFilters(Request $request): array
    {
        $module = (string) $request->query('module', '');
        if (! in_array($module, ['apes-cic', 'shelter-rescue', 'pet-care-clinic'], true)) {
            $module = '';
        }

        return [
            'module' => $module,
            'from' => $this->hubFilterDate($request->query('from')),
            'to' => $this->hubFilterDate($request->query('to')),
        ];
    }

    /**
     * @return array{module: string, from: ?Carbon, to: ?Carbon}
     */
    private function emptyHubListFilters(): array
    {
        return [
            'module' => '',
            'from' => null,
            'to' => null,
        ];
    }

    private function hubFilterDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)?->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function hubViewerCanManageProfileLinking(User $viewer, User $managedUser): bool
    {
        if ($viewer->suspended_at !== null) {
            return false;
        }

        if ($viewer->can('admin.users.manage') || $viewer->can('admin.public-profiles.manage')) {
            return ! app(AuthorizationProfile::class)->hasDirectoryProtectedEligibility($managedUser);
        }

        return $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_MANAGE)
            && ! app(AuthorizationProfile::class)->hasDirectoryProtectedEligibility($managedUser);
    }

    protected function hubOpenProfileLink(User $managedUser): ?ProfileLink
    {
        return ProfileLink::query()
            ->whereNull('unlinked_at')
            ->where(static function ($query) use ($managedUser): void {
                $query->where('account_user_id', $managedUser->id)
                    ->orWhere('profile_user_id', $managedUser->id);
            })
            ->with(['accountUser', 'profileUser'])
            ->latest('id')
            ->first();
    }

    protected function hubViewerCanManageAccess(User $viewer, User $managedUser): bool
    {
        if ($viewer->suspended_at !== null) {
            return false;
        }

        // Administrators reach AuthorizationMutationService so self-change and
        // other privileged denials stay audited redirects, not a bare 403.
        if ($viewer->can('admin.users.manage')) {
            return true;
        }

        if ($viewer->is($managedUser)) {
            return false;
        }

        return $viewer->can(AuthorizationProfile::PERMISSION_CLIENT_MANAGE)
            && ! $managedUser->isProfileOnly()
            && ! app(AuthorizationProfile::class)->hasDirectoryProtectedEligibility($managedUser);
    }

    private function hubLastSignInAt(User $managedUser): ?Carbon
    {
        $at = AuditLog::query()
            ->where('auditable_type', $managedUser->getMorphClass())
            ->where('auditable_id', $managedUser->id)
            ->whereIn('event', [
                'auth.public_login_success',
                'auth.login_success',
                'auth.passkey_login_success',
                'auth.local_staff_login_success',
                'auth.signed_in',
            ])
            ->latest('id')
            ->value('created_at');

        return $at instanceof Carbon ? $at : (is_string($at) && $at !== '' ? Carbon::parse($at) : null);
    }

    /**
     * @return list<string>
     */
    private function hubRoleLabels(User $managedUser): array
    {
        $managedUser->loadMissing('roles');

        return $managedUser->roles
            ->map(static function ($role): string {
                $name = (string) $role->name;

                return DefaultJobRoles::isDefault($name)
                    ? DefaultJobRoles::title($name)
                    : $name;
            })
            ->filter()
            ->values()
            ->all();
    }
}

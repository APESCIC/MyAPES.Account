<?php

namespace App\Services;

use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\User;
use App\Core\Auth\DirectorySource;
use App\Core\Auth\DirectoryUserProfile;
use App\Support\DirectoryImmutableMappings;
use Illuminate\Support\Collection;

/**
 * Live group membership for Admin → Groups.
 *
 * OIDC-only since v0.86.0 (#1036): membership read from app users holding the mapped role.
 */
class DirectoryGroupMembershipReader
{
    public function __construct(
        private readonly AuthorizationProfile $authorizationProfile,
    ) {}

    public function usesAppRoleHolders(): bool
    {
        // Always true as of v0.86.0 (#1036): directory sync removed, only OIDC is supported.
        return true;
    }

    /**
     * @return array{
     *     members: list<DirectoryUserProfile>,
     *     directoryUnavailable: bool,
     *     memberCount: int
     * }
     */
    public function forGroup(DirectoryGroup $group): array
    {
        $members = $this->appRoleHolders($group);
        $count = count($members);
        $this->refreshCatalogueCount($group, $count);

        return [
            'members' => $members,
            'directoryUnavailable' => false,
            'memberCount' => $count,
        ];
    }

    public function refreshCatalogueCount(DirectoryGroup $group, ?int $count = null): int
    {
        if ($count === null) {
            $count = count($this->appRoleHolders($group));
        }

        if ((int) $group->member_count !== $count) {
            $group->forceFill(['member_count' => $count])->save();
        }

        return $count;
    }

    /**
     * @param  Collection<int, DirectoryGroup>  $groups
     */
    public function refreshCatalogueCounts(Collection $groups): void
    {
        foreach ($groups as $group) {
            $this->refreshCatalogueCount($group);
        }
    }

    /**
     * @return list<DirectoryUserProfile>
     */
    private function appRoleHolders(DirectoryGroup $group): array
    {
        $roleName = DirectoryImmutableMappings::all()[$group->name] ?? null;

        if ($roleName === null) {
            return [];
        }

        $legacy = $this->authorizationProfile->legacyAccessLevelFor($roleName);

        $query = User::query()
            ->with('staffProfile')
            ->withAccessLevels([$legacy])
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->whereNull('staff_directory_inactive_at');

        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(static fn (User $user): DirectoryUserProfile => new DirectoryUserProfile(
                email: (string) $user->email,
                name: (string) $user->name,
                jobTitle: $user->staffProfile?->job_title,
                workPhone: $user->staffProfile?->work_phone,
                groups: [$group->name],
            ))
            ->all();
    }
}

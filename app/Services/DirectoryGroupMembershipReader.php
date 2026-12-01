<?php

namespace App\Services;

use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\User;
use App\Core\Auth\DirectorySource;
use App\Core\Auth\DirectoryUserProfile;
use App\Exceptions\DirectoryUnavailable;
use App\Support\DirectoryImmutableMappings;
use Illuminate\Support\Collection;

/**
 * Live group membership for Admin → Groups.
 *
 * LDAP/shadow: directory lookup. OIDC: app users holding the mapped role.
 */
class DirectoryGroupMembershipReader
{
    public function __construct(
        private readonly LdapUserResolver $directory,
        private readonly AuthorizationProfile $authorizationProfile,
    ) {}

    public function usesAppRoleHolders(): bool
    {
        // LDAP and shadow still list live directory members; OIDC uses app roles.
        return DirectorySource::configured() === DirectorySource::Oidc;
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
        if ($this->usesAppRoleHolders()) {
            $members = $this->appRoleHolders($group);
            $count = count($members);
            $this->refreshCatalogueCount($group, $count);

            return [
                'members' => $members,
                'directoryUnavailable' => false,
                'memberCount' => $count,
            ];
        }

        try {
            $members = $this->directory->membersOfGroup($group->name);
        } catch (DirectoryUnavailable) {
            return [
                'members' => [],
                'directoryUnavailable' => true,
                'memberCount' => (int) ($group->member_count ?? 0),
            ];
        }

        return [
            'members' => $members,
            'directoryUnavailable' => false,
            'memberCount' => count($members),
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
        if (! $this->usesAppRoleHolders()) {
            return;
        }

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
            ->withAccessLevels([$legacy]);

        if (DirectorySource::configured() === DirectorySource::Oidc) {
            $query->whereNotNull('oidc_sub')
                ->whereRaw("TRIM(oidc_sub) <> ''")
                ->whereNull('staff_directory_inactive_at');
        }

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

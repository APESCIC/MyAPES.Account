<?php

namespace App\Services;

use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectoryUserProfile;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\DirectoryIdentityNotFound;
use App\Exceptions\DirectoryUnavailable;
use App\Support\DirectoryGroupPrefix;
use Illuminate\Support\Str;

class OidcClaimsGroupSource implements DirectoryGroupSource
{
    public function resolveByEmail(string $email, ?OidcIdentity $identity = null): array
    {
        return $this->managedGroupsFromIdentity($email, $identity);
    }

    public function profileForEmail(string $email, ?OidcIdentity $identity = null): DirectoryUserProfile
    {
        $groups = $this->managedGroupsFromIdentity($email, $identity);
        $normalizedEmail = Str::lower(trim($email));

        return new DirectoryUserProfile(
            email: $normalizedEmail,
            name: trim((string) ($identity?->name ?? '')) ?: $normalizedEmail,
            jobTitle: null,
            workPhone: null,
            groups: $groups,
        );
    }

    public function membersOfGroup(string $groupName): array
    {
        // Catalogue membership is filled from app users in oidc mode (#1026).
        return [];
    }

    public function enumerateGroups(): array
    {
        throw new DirectoryUnavailable(
            'OIDC group source cannot enumerate the Cloudron directory catalogue.',
        );
    }

    /**
     * @return array<int, string>
     */
    private function managedGroupsFromIdentity(string $email, ?OidcIdentity $identity): array
    {
        if ($identity === null) {
            throw new DirectoryIdentityNotFound(
                'OIDC group claims are required when the directory source is oidc.',
            );
        }

        $normalizedEmail = Str::lower(trim($email));
        $claimEmail = $identity->email !== null ? Str::lower(trim($identity->email)) : null;

        if ($normalizedEmail === '' || $claimEmail === null || ! hash_equals($normalizedEmail, $claimEmail)) {
            throw new DirectoryIdentityNotFound(
                'OIDC identity email does not match the authenticated user.',
            );
        }

        $groups = DirectoryGroupPrefix::filterGroups($identity->groups);

        if ($groups === []) {
            throw new DirectoryIdentityNotFound(
                'No OIDC identity matched the authenticated user.',
            );
        }

        return $groups;
    }
}

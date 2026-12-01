<?php

namespace App\Services;

use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectoryUserProfile;
use App\Core\Auth\OidcIdentity;
use App\Support\DirectoryGroupPrefix;

/**
 * LDAP stays authoritative. OIDC groups are compared for mismatch counts only.
 */
class ShadowDirectoryGroupSource implements DirectoryGroupSource
{
    public function __construct(
        private readonly LdapGroupSource $ldap,
        private readonly OidcClaimsGroupSource $oidc,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function resolveByEmail(string $email, ?OidcIdentity $identity = null): array
    {
        $groups = $this->ldap->resolveByEmail($email, $identity);
        $this->compareWhenPossible($email, $groups, $identity);

        return $groups;
    }

    public function profileForEmail(string $email, ?OidcIdentity $identity = null): DirectoryUserProfile
    {
        $profile = $this->ldap->profileForEmail($email, $identity);
        $this->compareWhenPossible($email, $profile->groups, $identity);

        return $profile;
    }

    public function membersOfGroup(string $groupName): array
    {
        return $this->ldap->membersOfGroup($groupName);
    }

    public function enumerateGroups(): array
    {
        return $this->ldap->enumerateGroups();
    }

    /**
     * @param  array<int, string>  $ldapGroups
     */
    private function compareWhenPossible(string $email, array $ldapGroups, ?OidcIdentity $identity): void
    {
        if ($identity === null) {
            return;
        }

        try {
            $oidcGroups = $this->oidc->resolveByEmail($email, $identity);
        } catch (\Throwable) {
            $this->auditLogger->record('auth.directory_shadow_mismatch', context: [
                'ldap_group_count' => count($ldapGroups),
                'oidc_group_count' => 0,
                'only_in_ldap_count' => count($ldapGroups),
                'only_in_oidc_count' => 0,
                'reason' => 'oidc_unavailable_or_empty',
            ]);

            return;
        }

        $ldapSet = array_values(array_unique(DirectoryGroupPrefix::filterGroups($ldapGroups)));
        $oidcSet = array_values(array_unique(DirectoryGroupPrefix::filterGroups($oidcGroups)));
        sort($ldapSet);
        sort($oidcSet);

        if ($ldapSet === $oidcSet) {
            return;
        }

        $onlyLdap = array_values(array_diff($ldapSet, $oidcSet));
        $onlyOidc = array_values(array_diff($oidcSet, $ldapSet));

        $this->auditLogger->record('auth.directory_shadow_mismatch', context: [
            'ldap_group_count' => count($ldapSet),
            'oidc_group_count' => count($oidcSet),
            'only_in_ldap_count' => count($onlyLdap),
            'only_in_oidc_count' => count($onlyOidc),
        ]);
    }
}

<?php

namespace App\Services;

use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectoryUserProfile;
use App\Core\Auth\OidcIdentity;

class LdapGroupSource implements DirectoryGroupSource
{
    public function __construct(
        private readonly LdapUserResolver $directory,
    ) {}

    public function resolveByEmail(string $email, ?OidcIdentity $identity = null): array
    {
        return $this->directory->resolveByEmail($email);
    }

    public function profileForEmail(string $email, ?OidcIdentity $identity = null): DirectoryUserProfile
    {
        return $this->directory->profileForEmail($email);
    }

    public function membersOfGroup(string $groupName): array
    {
        return $this->directory->membersOfGroup($groupName);
    }

    public function enumerateGroups(): array
    {
        return $this->directory->enumerateGroups();
    }
}

<?php

namespace App\Core\Auth\Contracts;

use App\Core\Auth\DirectoryUserProfile;
use App\Core\Auth\OidcIdentity;

interface DirectoryGroupSource
{
    /**
     * @return array<int, string>
     */
    public function resolveByEmail(string $email, ?OidcIdentity $identity = null): array;

    public function profileForEmail(string $email, ?OidcIdentity $identity = null): DirectoryUserProfile;

    /**
     * @return array<int, DirectoryUserProfile>
     */
    public function membersOfGroup(string $groupName): array;

    /**
     * @return array<int, array{name: string, external_id: ?string, member_count: int}>
     */
    public function enumerateGroups(): array;
}

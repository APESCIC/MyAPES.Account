<?php

namespace Tests\Fakes;

use App\Core\Auth\DirectoryUserProfile;
use App\Exceptions\DirectoryIdentityNotFound;
use App\Services\LdapUserResolver;
use App\Support\DirectoryGroupPrefix;
use Illuminate\Support\Str;
use Throwable;

final class FakeLdapUserResolver extends LdapUserResolver
{
    /**
     * @var array<int, string>
     */
    public array $groups = [];

    public ?Throwable $failure = null;

    /**
     * @var array<int, string>
     */
    public array $resolvedEmails = [];

    /**
     * @var array<string, array<int, DirectoryUserProfile>>
     */
    public array $membersByGroup = [];

    /**
     * @return array<int, string>
     */
    public function resolveByEmail(string $email): array
    {
        $normalizedEmail = Str::lower(trim($email));
        $this->resolvedEmails[] = $normalizedEmail;

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return DirectoryGroupPrefix::filterGroups($this->groups);
    }

    public function profileForEmail(string $email): DirectoryUserProfile
    {
        $normalizedEmail = Str::lower(trim($email));

        if ($this->failure !== null) {
            throw $this->failure;
        }

        // resolveByEmail already records the lookup when called first; keep profile
        // lookups consistent for callback tests that assert resolvedEmails.
        if ($this->resolvedEmails === [] || end($this->resolvedEmails) !== $normalizedEmail) {
            $this->resolvedEmails[] = $normalizedEmail;
        }

        $groups = DirectoryGroupPrefix::filterGroups($this->groups);

        if ($groups === []) {
            throw new DirectoryIdentityNotFound(
                'No LDAP identity matched the authenticated user.',
            );
        }

        return new DirectoryUserProfile(
            email: $normalizedEmail,
            name: 'Directory Test User',
            jobTitle: 'Coordinator',
            workPhone: null,
            groups: $groups,
        );
    }

    /**
     * @return array<int, DirectoryUserProfile>
     */
    public function membersOfGroup(string $groupName): array
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        $normalizedGroup = strtolower(trim($groupName));

        return $this->membersByGroup[$normalizedGroup] ?? [];
    }
}

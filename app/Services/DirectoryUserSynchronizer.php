<?php

namespace App\Services;

use App\Core\Accounts\User;
use App\Exceptions\DirectoryUnavailable;
use Illuminate\Support\Str;

// Directory synchronisation via external lookup removed in v0.86.0 (#1036).
// synchronize() throws DirectoryUnavailable; user provisioning happens via OIDC callbacks (#1038).
// SUSPENSION_REASON_DIRECTORY_DISABLED is kept: used by OidcAuthController and RevalidateDirectoryAccess.
class DirectoryUserSynchronizer
{
    public const SUSPENSION_REASON_DIRECTORY_DISABLED = 'directory-disabled';

    public function __construct(
        private readonly DirectoryRoleSynchronizer $roles,
        private readonly StaffProfileDirectorySynchronizer $staffProfiles,
    ) {}

    /**
     * @return array{
     *     seen: int,
     *     created: int,
     *     updated: int,
     *     suspended: int,
     *     unsuspended: int
     * }
     */
    public function synchronize(): array
    {
        // User synchronisation via external directory lookup retired in v0.86.0 (#1036).
        // User provisioning now happens exclusively via OIDC login callbacks (#1038).
        throw new DirectoryUnavailable(
            'Directory user synchronisation is not available in OIDC-only mode (retired in v0.86.0, #1036).',
        );
    }

    public function clearDirectoryDisabledSuspension(User $user): bool
    {
        if ($user->suspended_at === null
            || $user->suspension_reason !== self::SUSPENSION_REASON_DIRECTORY_DISABLED) {
            return false;
        }

        $user->forceFill([
            'suspended_at' => null,
            'suspended_by' => null,
            'suspension_reason' => null,
            'authorization_epoch' => (int) $user->authorization_epoch + 1,
        ]);
        $user->setRememberToken(Str::random(60));

        return true;
    }
}

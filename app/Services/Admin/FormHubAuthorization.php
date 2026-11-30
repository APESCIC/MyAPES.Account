<?php

namespace App\Services\Admin;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Scoped Admin → Forms access (#998).
 */
final class FormHubAuthorization
{
    public function __construct(
        private readonly AuthorizationProfile $profile,
        private readonly Gate $gate,
    ) {}

    public function canAccess(?User $user): bool
    {
        return $user !== null
            && $this->gate->forUser($user)->allows(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
    }

    public function canUseFullFormsAdmin(?User $user): bool
    {
        return $user !== null
            && $this->gate->forUser($user)->allows('admin.settings.manage');
    }

    public function hasFullAdminPanel(?User $user): bool
    {
        return $user !== null
            && $this->gate->forUser($user)->allows('admin.analytics.view');
    }

    public function auditActorCapacity(?User $user): string
    {
        if ($user === null) {
            return 'unknown';
        }

        if ($this->canUseFullFormsAdmin($user) || $this->profile->isAdministrator($user)) {
            return 'administrator';
        }

        if ($this->canAccess($user)) {
            return 'forms_manager';
        }

        return 'unknown';
    }
}
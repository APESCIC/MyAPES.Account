<?php

namespace App\Support;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;

/**
 * Workbench queue helpers for the dashboard attention list (#1109 / #1110).
 */
final class WorkbenchQueues
{
    /**
     * Staff-class users (student, volunteer, staff, admin) see assignee queues.
     */
    public static function usesAssigneeQueues(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Whether the user has any work queues they may open (nav gating, #1110).
     */
    public static function hasAccess(User $user): bool
    {
        if (! self::usesAssigneeQueues($user)) {
            return false;
        }

        $profile = app(AuthorizationProfile::class);

        if ($profile->isAdministrator($user)) {
            return true;
        }

        foreach ([
            'apes-cic.tickets.view-all',
            'apes-cic.cases.view-all',
            'shelter-rescue.tickets.view-all',
            'shelter-rescue.cases.view-all',
            'pet-care-clinic.tickets.view-all',
            'pet-care-clinic.consultations.view-all',
            'apes-cic.recruitment.review-applications',
            'apes-cic.recruitment.view-all',
        ] as $ability) {
            if ($user->can($ability)) {
                return true;
            }
        }

        return false;
    }
}

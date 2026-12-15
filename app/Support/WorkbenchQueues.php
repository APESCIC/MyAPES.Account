<?php

namespace App\Support;

use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\User;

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
        return app(AccountClassifier::class)->hasStaffSideRole($user);
    }

    /**
     * Whether the user may open the Workbench nav entry (#1110).
     * Staff-class roles (student, volunteer, staff, admin) see it; public users do not.
     * Empty queues still show the workbench empty state rather than hiding the link.
     */
    public static function hasAccess(User $user): bool
    {
        return self::usesAssigneeQueues($user);
    }
}

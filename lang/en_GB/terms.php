<?php

/**
 * Canonical product labels for MyAPES Account (#267).
 *
 * Prefer __('terms.key') and trans_choice('terms.key', $n).
 * Human glossary: docs/glossary.md. Deprecated synonyms: config/glossary.php.
 */
return [
    'app_name' => 'MyAPES Account',
    'core' => 'Core',

    'module' => 'Module|Modules',
    'modules' => 'Modules',
    'plugin' => 'Plugin|Plugins',
    'plugins' => 'Plugins',
    'extension' => 'Extension|Extensions',
    'extensions' => 'Extensions',
    'addon' => 'Add-on|Add-ons',
    'addons' => 'Add-ons',
    'plugin_enablement' => 'Plugin enablement',
    'plugin_settings' => 'Plugin settings',
    'control_centre' => 'Control centre',
    'catalogue' => 'Catalogue',

    'admin' => 'Admin',

    'public_account' => 'Public Account|Public Accounts',
    'public_accounts' => 'Public Accounts',
    'staff_account' => 'Staff Account|Staff Accounts',
    'staff_accounts' => 'Staff Accounts',
    'public_profile' => 'Public Profile|Public Profiles',
    'public_profiles' => 'Public Profiles',
    'client' => 'Client|Clients',
    'clients' => 'Clients',
    'caller' => 'Caller|Callers',
    'callers' => 'Callers',

    // Deprecated labels (kept for transition; prefer public_account / staff_account).
    'public_user' => 'Public user|Public users',
    'public_users' => 'Public users',
    'staff' => 'Staff',
    'staff_users' => 'Staff users',

    'job_role' => 'Job role|Job roles',
    'job_roles' => 'Job roles',
    'access_group' => 'Group|Groups',
    'access_groups' => 'Groups',
    'permission' => 'Permission|Permissions',
    'permissions' => 'Permissions',
    'permission_catalogue' => 'Permission catalogue',

    'recruitment_role' => 'Role|Roles',
    'recruitment_roles' => 'Roles',
    'open_roles' => 'Open roles',
    'my_applications' => 'My applications',
    'applications' => 'Applications',
    'recruitment' => 'Recruitment',

    'apes_cic' => 'APES CIC',
    'pet_care_clinic' => 'Pet Care Clinic',
    'pet_care_clinic_full' => 'APES Pet Care Clinic',
    'shelter_and_rescue' => 'Shelter and Rescue',
    'shelter_and_rescue_full' => 'APES Shelter and Rescue',

    'tickets' => 'Tickets',
    'cases' => 'Cases',
    'consultations' => 'Consultations',
    'pet_profiles' => 'Pet Profiles',

    'dashboard' => 'Dashboard',
    'profile' => 'Profile',
    'access' => 'Access',

    /*
     * Workflow display labels. Keys are the stored snake_case values; labels are Title Case.
     */
    'status' => [
        'submitted' => 'Submitted',
        'under_review' => 'Under Review',
        'shortlisted' => 'Shortlisted',
        'accepted' => 'Accepted',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
        'draft' => 'Draft',
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'in_review' => 'In Review',
        'waiting_on_user' => 'Waiting on User',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
    ],

    'priority' => [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'urgent' => 'Urgent',
    ],

    'case_type' => [
        'adoption' => 'Adoption',
        'surrender' => 'Surrender',
        'rescue' => 'Rescue',
        'fostering' => 'Fostering',
    ],

    'recruitment_category' => [
        'staff' => 'Staff',
        'volunteer' => 'Volunteer',
        'student' => 'Student',
    ],

    'sex' => [
        'male' => 'Male',
        'female' => 'Female',
        'unknown' => 'Unknown',
    ],

    'neutering_status' => [
        'neutered' => 'Neutered',
        'not_neutered' => 'Not Neutered',
        'unknown' => 'Unknown',
    ],
    'ticket_area' => [
        'adoption' => 'Adoption',
        'surrender' => 'Surrender',
        'rescue' => 'Rescue',
        'fostering' => 'Fostering',
        'animal_welfare' => 'Animal Welfare',
        'appointment' => 'Appointment',
        'consultation' => 'Consultation',
        'prescription' => 'Prescription',
        'billing' => 'Billing',
        'follow_up' => 'Follow Up',
        'other' => 'Other',
    ],
];

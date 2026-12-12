<?php

namespace App\Support;

use App\Core\Access\PermissionNaming;
use App\Core\Extensions\Modules\ModulePackageRegistry;
use App\Core\Extensions\Plugins\PluginRegistry;

/**
 * Human-readable titles and descriptions for code-owned permission keys.
 *
 * Catalogue `group` stays for finer labels (Accounts, Directory, …). Structure
 * layer (Core / Module / Plugin) comes from {@see PermissionNaming} (#292).
 */
final class PermissionDescriptions
{
    /** @var array<string, array{title: string, description: string, group: string}> */
    private const CATALOGUE = [
        'staff.access' => [
            'title' => 'Staff area access',
            'description' => 'Open the staff workspace and staff-only navigation.',
            'group' => 'Access',
        ],
        'admin.access' => [
            'title' => 'Admin panel access',
            'description' => 'Open the day-to-day Admin panel for account operations.',
            'group' => 'Access',
        ],
        'admin.users.view' => [
            'title' => 'View accounts',
            'description' => 'Browse public and staff accounts and open account detail pages.',
            'group' => 'Accounts',
        ],
        'admin.users.manage' => [
            'title' => 'Manage accounts',
            'description' => 'Update profiles, assign custom roles, and suspend or reactivate accounts.',
            'group' => 'Accounts',
        ],
        'admin.public-profiles.view' => [
            'title' => 'View Public Profiles',
            'description' => 'Browse profile-only Public Profiles in Admin → People.',
            'group' => 'Accounts',
        ],
        'admin.public-profiles.manage' => [
            'title' => 'Manage Public Profiles',
            'description' => 'Edit profile-only Public Profiles using the shared client form.',
            'group' => 'Accounts',
        ],
        'admin.security.view' => [
            'title' => 'View Security',
            'description' => 'Open Admin → Security (overview, audit log, Keys and secrets, sign-in policy).',
            'group' => 'Security',
        ],
        'admin.security.manage' => [
            'title' => 'Manage Security',
            'description' => 'Change sign-in policy, export the audit log, and manage Keys and secrets (with step-up).',
            'group' => 'Security',
        ],
        'staff.clients.create' => [
            'title' => 'Create public client accounts',
            'description' => 'Create a local public client account with a phone PIN and optional set-password email (staff, volunteers and students).',
            'group' => 'Accounts',
        ],
        'staff.clients.view' => [
            'title' => 'View public client profiles',
            'description' => 'Open a public client profile hub, see their records, add internal notes, and start a ticket or case for them.',
            'group' => 'Accounts',
        ],
        'staff.clients.search' => [
            'title' => 'Search public client accounts',
            'description' => 'Search public client accounts by name, email, username or phone on the Clients page.',
            'group' => 'Accounts',
        ],
        'staff.clients.manage' => [
            'title' => 'Manage public client accounts',
            'description' => 'Update public client accounts beyond search and profile view (staff and administrators).',
            'group' => 'Accounts',
        ],
        'staff.clients.sensitive' => [
            'title' => 'View sensitive client account data',
            'description' => 'Access sensitive client account fields reserved for administrators.',
            'group' => 'Accounts',
        ],
        'staff.messages.send' => [
            'title' => 'Send email to own-module users',
            'description' => 'Compose and send staff email to users in modules the sender can access (staff, volunteers and students by default).',
            'group' => 'Messaging',
        ],
        'staff.messages.send.all' => [
            'title' => 'Send email to all users',
            'description' => 'Send staff email to any recipient group, including all users. Granted to administrators by default; grantable to other groups.',
            'group' => 'Messaging',
        ],
        'staff.messages.history.view' => [
            'title' => 'View own sent email history',
            'description' => 'Open the staff email history for messages the sender queued or sent.',
            'group' => 'Messaging',
        ],
        'admin.analytics.view' => [
            'title' => 'View admin overview',
            'description' => 'See operational KPIs on the Admin overview.',
            'group' => 'Accounts',
        ],
        'admin.groups.view' => [
            'title' => 'View directory groups',
            'description' => 'Browse Cloudron directory groups and their role mappings.',
            'group' => 'Directory',
        ],
        'admin.group-mappings.manage' => [
            'title' => 'Manage group mappings',
            'description' => 'Map Cloudron directory groups to roles. Past directory sync runs are history only.',
            'group' => 'Directory',
        ],
        'admin.roles.view' => [
            'title' => 'View roles',
            'description' => 'Browse protected and custom roles and their permissions.',
            'group' => 'Authorization',
        ],
        'admin.roles.manage' => [
            'title' => 'Manage custom roles',
            'description' => 'Create, update, and delete custom roles and their permission sets.',
            'group' => 'Authorization',
        ],
        'admin.permissions.view' => [
            'title' => 'View permissions',
            'description' => 'Browse the code-owned permission catalogue and which roles hold each permission.',
            'group' => 'Authorization',
        ],
        'admin.modules.view' => [
            'title' => 'View plugins',
            'description' => 'Review first-party plugin registry status across Services.',
            'group' => 'Platform',
        ],
        'admin.modules.manage' => [
            'title' => 'Manage plugins',
            'description' => 'Install, enable, or disable first-party plugins and their navigation.',
            'group' => 'Platform',
        ],
        'admin.addons.view' => [
            'title' => 'View add-ons',
            'description' => 'See installable integrations on the Admin catalogue Add-ons tab.',
            'group' => 'Platform',
        ],
        'admin.addons.manage' => [
            'title' => 'Manage add-ons',
            'description' => 'Enable or disable installable integrations from the Admin catalogue.',
            'group' => 'Platform',
        ],
        'admin.maintenance.manage' => [
            'title' => 'Manage maintenance mode',
            'description' => 'Activate or deactivate application maintenance mode.',
            'group' => 'Platform',
        ],
        'admin.emails.view' => [
            'title' => 'View email templates',
            'description' => 'Browse registered email templates and preview them with sample data.',
            'group' => 'Email',
        ],
        'admin.emails.manage' => [
            'title' => 'Manage email templates',
            'description' => 'Send test emails, resend verification safely, and edit subject and intro wording.',
            'group' => 'Email',
        ],
        'admin.settings.view' => [
            'title' => 'View settings',
            'description' => 'Open Admin → Settings (General, Integrations, Push, API clients, webhooks and API docs) and Admin → Emails → Import, without seeing any saved secret.',
            'group' => 'Platform',
        ],
        'admin.settings.manage' => [
            'title' => 'Manage settings',
            'description' => 'Change Admin → Settings, including general options such as public registration and the site banner, and the reply mailbox details in Admin → Emails → Import.',
            'group' => 'Platform',
        ],
        'forms.manage' => [
            'title' => 'Manage forms',
            'description' => 'Create and edit forms in Admin → Forms, publish them, and copy embed codes. Granted to administrators by default; only administrators can add or remove this permission from a role.',
            'group' => 'Forms',
        ],
    ];

    public static function title(string $permission): string
    {
        $key = 'admin.permissions.labels.'.str_replace('.', '_', $permission);

        if (trans()->has($key)) {
            return __($key);
        }

        return self::CATALOGUE[$permission]['title']
            ?? self::pluginAbilityLabel($permission)
            ?? self::headlineFromKey($permission);
    }

    private static function pluginAbilityLabel(string $permission): ?string
    {
        $parts = explode('.', $permission);
        $plugins = app(PluginRegistry::class);

        if (count($parts) !== 3 || ! $plugins->has($parts[1])) {
            return null;
        }

        foreach ($plugins->plugin($parts[1])->permissions as $ability) {
            if ($ability->ability === $parts[2]) {
                return $ability->label;
            }
        }

        return null;
    }

    public static function description(string $permission): string
    {
        return self::CATALOGUE[$permission]['description']
            ?? 'Application permission: '.$permission;
    }

    public static function group(string $permission): string
    {
        if (isset(self::CATALOGUE[$permission])) {
            return self::CATALOGUE[$permission]['group'];
        }

        if (str_contains($permission, '.')) {
            $parts = explode('.', $permission);

            return self::pluginGroupLabel($parts[0], $parts[1])
                ?? self::headlineFromKey($parts[0].'.'.$parts[1]);
        }

        return 'Other';
    }

    private static function pluginGroupLabel(string $moduleSlug, string $pluginSlug): ?string
    {
        $modules = app(ModulePackageRegistry::class);
        $plugins = app(PluginRegistry::class);

        if (! $modules->has($moduleSlug) || ! $plugins->has($pluginSlug)) {
            return null;
        }

        return $modules->module($moduleSlug)->name.' · '.$plugins->plugin($pluginSlug)->name;
    }

    public static function layer(string $permission): string
    {
        return PermissionNaming::layer($permission);
    }

    /**
     * @return array<int, string>
     */
    public static function matchingKeys(string $needle): array
    {
        $needle = strtolower(trim($needle));
        if ($needle === '') {
            return [];
        }

        $matches = [];
        foreach (self::CATALOGUE as $key => $meta) {
            $haystack = strtolower(
                $key.' '.$meta['title'].' '.$meta['description'].' '.$meta['group'].' '.self::layer($key),
            );
            if (str_contains($haystack, $needle)) {
                $matches[] = $key;
            }
        }

        return $matches;
    }

    /**
     * Catalogue subgroup labels (Accounts, Directory, plugin pair headlines).
     *
     * @return array<int, string>
     */
    public static function groupsFor(iterable $permissionNames): array
    {
        $groups = [];
        foreach ($permissionNames as $name) {
            $groups[] = self::group((string) $name);
        }

        $groups = array_values(array_unique($groups));
        sort($groups);

        return $groups;
    }

    /**
     * Structure layers for Access UI filters (#292).
     *
     * @return array<int, string>
     */
    public static function layersFor(iterable $permissionNames): array
    {
        return PermissionNaming::layersFor($permissionNames);
    }

    /**
     * @return array{title: string, description: string, group: string, layer: string}
     */
    public static function meta(string $permission): array
    {
        return [
            'title' => self::title($permission),
            'description' => self::description($permission),
            'group' => self::group($permission),
            'layer' => self::layer($permission),
        ];
    }

    private static function headlineFromKey(string $permission): string
    {
        return str($permission)
            ->replace('.', ' ')
            ->replace('-', ' ')
            ->headline()
            ->toString();
    }
}

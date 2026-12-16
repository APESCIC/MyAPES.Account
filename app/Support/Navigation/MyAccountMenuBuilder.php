<?php

namespace App\Support\Navigation;

use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Support\WorkbenchQueues;
use Illuminate\Support\Facades\Route;

/**
 * My Account top mega: account items, then Staff tools, then global Admin (Decision 13 / #1052).
 */
final class MyAccountMenuBuilder
{
    public function __construct(
        private readonly AccountClassifier $accounts,
        private readonly AuthorizationProfile $profile,
        private readonly NavigationPermissionCache $permissions,
        private readonly StaffTopMenuBuilder $staffTopMenus,
    ) {}

    public function forUser(User $user, ?NavPanel $adminPanel): MegaMenuTopItem
    {
        $accountItems = $this->accountItems();
        $groups = [
            new NavGroup('account', __('workspace.groups.account'), $accountItems),
        ];

        $staffTools = $this->staffToolItems($user);
        if ($staffTools !== []) {
            $groups[] = new NavGroup('staff_tools', __('workspace.groups.staff_tools'), $staffTools);
        }

        $adminItems = $this->adminItems($user, $adminPanel);
        if ($adminItems !== []) {
            $groups[] = new NavGroup('admin', __('workspace.panels.admin'), $adminItems);
        }

        $patterns = [];
        foreach ($groups as $group) {
            foreach ($group->items as $item) {
                $patterns = [...$patterns, ...$item->activePatterns];
            }
        }

        return new MegaMenuTopItem(
            'account.my',
            __('workspace.nav.my_account'),
            'circle-user-round',
            route('dashboard'),
            $groups,
            array_values(array_unique($patterns)),
            __('workspace.nav.my_account_description'),
            __('workspace.nav.my_account'),
        );
    }

    /**
     * @return list<NavItem>
     */
    private function accountItems(): array
    {
        $items = [
            new NavItem(
                'account.home',
                __('workspace.nav.home'),
                route('dashboard'),
                'layout-dashboard',
                ['dashboard'],
                ['home', 'dashboard'],
            ),
            new NavItem(
                'account.data',
                __('account.settings.tabs.data'),
                route('account.show'),
                'id-card',
                ['account.show'],
                ['data', 'account'],
            ),
            new NavItem(
                'account.profile',
                __('account.settings.tabs.profile'),
                route('account.profile'),
                'user-round',
                ['account.profile', 'profile.*'],
                ['profile'],
            ),
            new NavItem(
                'account.security',
                __('account.settings.tabs.security'),
                route('account.security'),
                'shield',
                ['account.security', 'two-factor.setup'],
                ['security', 'password', '2fa'],
            ),
            new NavItem(
                'account.requests',
                __('account.settings.tabs.requests'),
                route('account.requests'),
                'inbox',
                ['account.requests'],
                ['requests', 'tickets', 'applications'],
            ),
            new NavItem(
                'account.consents',
                __('account.settings.tabs.consents'),
                route('account.consents'),
                'badge-check',
                ['account.consents'],
                ['consents', 'preferences'],
            ),
            new NavItem(
                'account.download',
                __('account.settings.tabs.download'),
                route('account.download'),
                'download',
                ['account.download'],
                ['download', 'erasure', 'deletion'],
            ),
            new NavItem(
                'account.privacy',
                __('account.settings.tabs.privacy'),
                route('account.privacy'),
                'lock',
                ['account.privacy', 'account.privacy.*'],
                ['privacy'],
            ),
        ];

        if (Route::has('notifications.index')) {
            $items[] = new NavItem(
                'account.notifications',
                __('workspace.nav.notifications'),
                route('notifications.index'),
                'bell',
                ['notifications.*', 'profile.notifications.*'],
                ['notifications', 'alerts'],
            );
        }

        $items[] = new NavItem(
            'account.help',
            __('public.chrome.app.blade.help'),
            route('help'),
            'circle-help',
            ['help', 'help.*'],
            ['help'],
        );

        $items[] = new NavItem(
            'account.change-log',
            __('workspace.nav.change_log'),
            route('change-log.index'),
            'scroll-text',
            ['change-log.*'],
            ['change', 'log', 'release'],
        );

        return $items;
    }

    /**
     * Shared Staff tools live in My Account, not organisation menus (Decision 13).
     *
     * @return list<NavItem>
     */
    private function staffToolItems(User $user): array
    {
        if (! $this->accounts->hasStaffSideRole($user)) {
            return [];
        }

        $items = [];

        if (WorkbenchQueues::hasAccess($user)) {
            $items[] = new NavItem(
                'account.staff.workbench',
                __('workspace.nav.workbench'),
                route('dashboard'),
                'compass',
                ['dashboard'],
                ['workbench', 'queue', 'attention'],
            );
        }

        if ($this->permissions->can($user, AuthorizationProfile::PERMISSION_CLIENT_SEARCH)) {
            $items[] = new NavItem(
                'account.staff.find-client',
                __('workspace.clients.find'),
                route('clients.index'),
                'search',
                ['clients.index', 'clients.show'],
                ['client', 'search', 'find'],
            );
        }

        if ($this->permissions->can($user, AuthorizationProfile::PERMISSION_CLIENT_CREATE)) {
            $items[] = new NavItem(
                'account.staff.add-client',
                __('workspace.clients.add'),
                route('clients.index').'#create',
                'user-plus',
                ['clients.index', 'clients.store'],
                ['client', 'create', 'add'],
            );
        }

        if ($this->permissions->can($user, 'admin.users.view')) {
            $items[] = new NavItem(
                'account.staff.client-directory',
                __('workspace.clients.directory'),
                route('admin.public-accounts.index'),
                'users',
                ['admin.public-accounts.*'],
                ['client', 'directory'],
            );
        }

        $items[] = new NavItem(
            'account.staff.callers',
            __('workspace.clients.find_caller'),
            route('callers.index'),
            'phone',
            ['callers.*'],
            ['caller', 'phone'],
        );

        if ($this->permissions->can($user, AuthorizationProfile::PERMISSION_MESSAGES_SEND)
            || $this->permissions->can($user, AuthorizationProfile::PERMISSION_MESSAGES_HISTORY_VIEW)) {
            $items[] = new NavItem(
                'account.staff.messages',
                __('staff_messages.nav'),
                route('messages.index'),
                'mail',
                ['messages.*'],
                ['message', 'email'],
            );
        }

        // Administrators use GitHub from the user menu; the report-problem route 404s for them.
        if ($this->accounts->isStaffSide($user)
            && ! $this->profile->isAdministrator($user)
            && Route::has('staff.report-problem.create')) {
            $items[] = new NavItem(
                'account.staff.report-problem',
                __('workspace.dock.report_problem'),
                route('staff.report-problem.create'),
                'life-buoy',
                ['staff.report-problem.*'],
                ['report', 'problem'],
            );
        }

        return $items;
    }

    /**
     * Global Admin area inside My Account (Decision 13). Org menus never list this.
     *
     * @return list<NavItem>
     */
    private function adminItems(User $user, ?NavPanel $adminPanel): array
    {
        if ($adminPanel === null || $adminPanel->groups === []) {
            $forms = $this->staffTopMenus->formsUserMenuItem($user);
            if ($forms === null) {
                return [];
            }

            return [
                new NavItem(
                    'account.admin.forms',
                    __('workspace.nav.forms'),
                    $forms->url,
                    $forms->icon,
                    $forms->activePatterns,
                    $forms->keywords,
                ),
            ];
        }

        $items = [
            new NavItem(
                'account.admin.home',
                __('workspace.nav.admin_home'),
                $adminPanel->home()?->url ?? route('admin.index'),
                'shield-check',
                ['admin.index'],
                ['admin', 'workspace'],
            ),
        ];

        foreach ($adminPanel->groups as $group) {
            if ($group->key === 'support' || $group->key === 'overview' || $group->isEmpty()) {
                continue;
            }

            foreach ($group->items as $item) {
                $items[] = new NavItem(
                    'account.admin.'.$item->key,
                    $item->label,
                    $item->url,
                    $item->icon,
                    $item->activePatterns,
                    $item->keywords,
                    description: $item->description,
                    badge: $item->badge,
                );
            }
        }

        return $items;
    }
}

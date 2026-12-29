<?php

namespace App\Support\Navigation;

use App\Contracts\ModuleNavigationProvider;
use App\Contracts\ModuleRegistry;
use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\User;
use App\Core\Extensions\Navigation\PublicNavigationItem;
use App\Core\Extensions\Navigation\PublicNavigationRegistry;
use App\Core\Extensions\Navigation\StaffPluginNavigationItem;
use App\Core\Extensions\Navigation\StaffPluginNavigationRegistry;
use App\Core\Extensions\Plugins\PluginRegistry;
use App\Core\Mail\Inbound\ImportQueue;
use App\Core\Qa\QaLogin;
use App\Core\Settings\GeneralSettings;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\HelpController;
use App\Modules\ModuleNavigationItem;
use App\Modules\SubCoreNavigation;
use App\Services\AdminSearchCatalogue;
use App\Services\AuthorizationProfile;
use App\Services\ModuleSettingsService;
use App\Support\Tour\GuidedTour;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Builds the workspace navigation (#384), replacing the permission logic that
 * used to live in the sidebar Blade. Hiding a link is not the security
 * boundary: every route keeps its own middleware.
 */
final class WorkspaceNavigation
{
    public function __construct(
        private readonly ModuleNavigationProvider $modules,
        private readonly ModuleRegistry $registry,
        private readonly StaffPluginNavigationRegistry $staffPlugins,
        private readonly PublicNavigationRegistry $publicPlugins,
        private readonly PluginRegistry $plugins,
        private readonly AdminSearchCatalogue $adminSearch,
        private readonly AuthorizationProfile $profile,
        private readonly Gate $gate,
        private readonly AccountClassifier $accounts,
        private readonly GeneralSettings $general,
        private readonly ImportQueue $importQueue,
        private readonly ModuleMegaMenuBuilder $megaMenus,
        private readonly StaffTopMenuBuilder $staffTopMenus,
        private readonly MyAccountMenuBuilder $myAccountMenu,
        private readonly AdminPluginNavigationRegistry $adminPlugins,
    ) {}

    public function forRequest(?User $user, Request $request): WorkspaceMenu
    {
        $adminCatalogue = $user === null ? [] : $this->adminSearch->entriesFor($user);
        $moduleNavigation = $user === null ? [] : $this->modules->forUser($user);

        $panels = $user === null
            ? [NavPanel::PUBLIC => $this->publicPanel()]
            : [
                NavPanel::STAFF => $this->staffPanel($user, $moduleNavigation),
                NavPanel::ADMIN => $this->adminPanel($user, $adminCatalogue),
            ];

        $panels = array_filter($panels, static fn (NavPanel $panel): bool => $panel->groups !== []);

        $audience = $user !== null && $this->accounts->hasStaffSideRole($user)
            ? \App\Core\Extensions\Plugins\PluginMenuAction::AUDIENCE_STAFF
            : \App\Core\Extensions\Plugins\PluginMenuAction::AUDIENCE_PUBLIC;

        $topItems = $user === null
            ? []
            : $this->buildTopItems($user, $moduleNavigation, $audience, $request, $panels);

        [$currentPanelKey, $activeItemKey] = $this->resolveActive($panels, $request, $user, $topItems);

        return new WorkspaceMenu(
            $panels,
            $currentPanelKey,
            $activeItemKey,
            $user === null ? [] : $this->quickActions($user, $moduleNavigation, $panels, $currentPanelKey),
            $this->settingsCommands($adminCatalogue),
            $user === null ? null : $this->dockUser($user),
            $topItems,
            $user === null ? [] : $this->userMenuItems($user, $panels[NavPanel::ADMIN] ?? null),
            $user === null ? $this->simpleLinks() : [],
        );
    }

    /**
     * @return list<NavItem>
     */
    private function simpleLinks(): array
    {
        $links = [];

        if (Route::has('tickets.public.index')) {
            $links[] = new NavItem(
                'guest.ticket',
                __('tickets::public.nav'),
                route('tickets.public.index'),
                'ticket',
                ['tickets.public.*'],
                $this->words('workspace.keywords.open_ticket'),
            );
        }

        if (Route::has('recruitment.index') && app(ModuleSettingsService::class)->recruitmentPublicBoardEnabled()) {
            $links[] = new NavItem(
                'guest.recruitment',
                __('workspace.nav.recruitment'),
                route('recruitment.index'),
                'briefcase-business',
                ['recruitment.*'],
                $this->pluginKeywords('recruitment'),
            );
        }

        $links[] = $this->bookingsItem();
        $links[] = new NavItem(
            'help',
            __('public.chrome.app.blade.help'),
            route('help'),
            'circle-help',
            ['help'],
            $this->words('workspace.keywords.help'),
        );
        $links[] = new NavItem(
            'public.login',
            __('public.chrome.app.blade.public_login'),
            route('public.login'),
            'log-in',
            ['public.login', 'password.*', 'two-factor.login'],
            $this->words('workspace.keywords.login'),
        );

        if ($this->general->registrationOpen()) {
            $links[] = new NavItem(
                'public.register',
                __('public.chrome.app.blade.register'),
                route('public.register'),
                'user-plus',
                ['public.register'],
                $this->words('workspace.keywords.register'),
            );
        }

        return $links;
    }

    /**
     * @return list<NavItem>
     */
    /**
     * @param  array<string, NavPanel>  $panels
     * @return list<MegaMenuTopItem>
     */
    private function buildTopItems(
        User $user,
        array $moduleNavigation,
        string $audience,
        Request $request,
        array $panels,
    ): array {
        $hasAdminPanel = isset($panels[NavPanel::ADMIN]);
        $routeName = $request->route()?->getName() ?? '';
        $onAdminPanel = $hasAdminPanel
            && (is_string($routeName) && str_starts_with($routeName, 'admin.'));

        if ($onAdminPanel && $hasAdminPanel) {
            return $this->staffTopMenus->adminPanelTopItems($panels[NavPanel::ADMIN]);
        }

        // Four top-level menus: organisations then My Account (#1051 / Decision 13).
        $items = $this->megaMenus->forAudience($user, $moduleNavigation, $audience);
        $items[] = $this->myAccountMenu->forUser($user, $panels[NavPanel::ADMIN] ?? null);

        return $items;
    }

    private function userMenuItems(User $user, ?NavPanel $adminPanel): array
    {
        $items = [
            new NavItem(
                'user.profile',
                __('account.settings.menu_label'),
                route('account.show'),
                'circle-user-round',
                ['account.*', 'profile.*', 'two-factor.setup'],
                $this->words('workspace.keywords.profile'),
            ),
        ];

        if ($adminPanel !== null) {
            $formsOnly = $this->staffTopMenus->canManageFormsPublic($user)
                && ! $this->staffTopMenus->hasFullAdminPanel($user);
            $items[] = new NavItem(
                $formsOnly ? 'user.forms-admin' : 'user.admin',
                $formsOnly ? __('workspace.nav.forms') : __('workspace.panels.admin'),
                $adminPanel->home()?->url ?? route('admin.index'),
                $formsOnly ? 'file-input' : 'shield-check',
                ['admin.index', 'admin.*'],
                $formsOnly ? ['forms', 'embed', 'ticket'] : ['admin', 'settings', 'workspace'],
            );
        }

        $items[] = new NavItem(
            'user.help',
            __('public.chrome.app.blade.help'),
            route('help'),
            'circle-help',
            ['help'],
            $this->words('workspace.keywords.help'),
        );

        if ($this->profile->isAdministrator($user)) {
            $items[] = new NavItem(
                'user.github',
                __('workspace.dock.github'),
                config('myapes.github.repository_url'),
                'github',
                [],
                ['github', 'repository', 'source'],
            );
            $items[] = new NavItem(
                'user.issue',
                __('workspace.dock.open_an_issue'),
                config('myapes.github.new_issue_url'),
                'circle-plus',
                [],
                ['issue', 'bug', 'github'],
            );
            $items[] = new NavItem(
                'user.discussions',
                __('workspace.dock.discussions'),
                config('myapes.github.discussions_url'),
                'messages-square',
                [],
                ['discussions', 'community', 'github'],
            );
        } elseif ($this->accounts->isStaffSide($user)) {
            $items[] = new NavItem(
                'user.report_problem',
                __('workspace.dock.report_problem'),
                route('staff.report-problem.create'),
                'life-buoy',
                ['staff.report-problem.*'],
                ['report', 'problem', 'bug', 'help'],
            );
        }

        $forms = $this->staffTopMenus->formsUserMenuItem($user);
        if ($forms !== null) {
            $items[] = $forms;
        }

        return $items;
    }

    private function dockUser(User $user): DockUser
    {
        $initials = collect(preg_split('/\s+/u', trim($user->name)) ?: [])
            ->filter()
            ->take(2)
            ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $qaProfile = QaLogin::enabled() ? QaLogin::profileFor($user) : null;

        return new DockUser(
            $user->name,
            $initials,
            $this->profile->displayLabel($user),
            $this->profile->qaSelectorFor($user),
            $qaProfile,
            $qaProfile === null ? null : QaLogin::picker(),
            $qaProfile !== null && session()->pull(QaLogin::CONFIRM) === true,
            $qaProfile === null ? null : QaLogin::safeReturnPath(request()->getRequestUri()),
        );
    }

    /**
     * @param  list<SubCoreNavigation>  $moduleNavigation
     */
    private function staffPanel(User $user, array $moduleNavigation): NavPanel
    {
        $overview = [
            new NavItem('dashboard', __('public.chrome.app.blade.dashboard'), route('dashboard'), 'layout-dashboard', ['dashboard'], $this->words('workspace.keywords.dashboard')),
            new NavItem('profile', __('account.settings.menu_label'), route('account.show'), 'user-round', ['account.*', 'profile.*', 'two-factor.setup'], $this->words('workspace.keywords.profile')),
        ];

        if ($this->accounts->hasStaffSideRole($user)) {
            $overview[] = new NavItem('callers', __('callers.nav'), route('callers.index'), 'search', ['callers.*'], ['caller', 'phone', 'call', 'verify', 'pin']);
            if ($user->can(AuthorizationProfile::PERMISSION_CLIENT_SEARCH)) {
                $overview[] = new NavItem('clients', __('clients.nav'), route('clients.index'), 'user-plus', ['clients.*'], ['client', 'create', 'public', 'pin', 'register', 'search']);
            }
            if ($user->can(AuthorizationProfile::PERMISSION_MESSAGES_SEND)
                || $user->can(AuthorizationProfile::PERMISSION_MESSAGES_HISTORY_VIEW)) {
                $overview[] = new NavItem('messages', __('staff_messages.nav'), route('messages.index'), 'mail', ['messages.*'], ['message', 'email', 'mail', 'campaign', 'broadcast']);
            }
        }

        $groups = [
            new NavGroup('overview', __('workspace.groups.overview'), $overview),
            ...$this->moduleGroups($user, $moduleNavigation),
        ];

        if (! $this->accounts->isStaffSide($user)) {
            $groups[] = new NavGroup('tools', __('workspace.groups.tools'), [
                $this->bookingsItem(),
            ]);
        }

        $support = [
            new NavItem('help', __('public.chrome.app.blade.help'), route('help'), 'circle-help', ['help'], $this->words('workspace.keywords.help')),
        ];

        if ($this->accounts->hasStaffSideRole($user)) {
            $support[] = new NavItem('help.staff', __('help.nav.staff_guide'), route('help.staff'), 'book-open', ['help.staff'], $this->words('help.keywords.staff_guide'));
        }

        $support[] = new NavItem('change-log', __('workspace.nav.change_log'), route('change-log.index'), 'scroll-text', ['change-log.*'], $this->words('workspace.keywords.change_log'));

        foreach ($this->publicPlugins->visibleTo($user) as $item) {
            $support[] = $this->publicItem($item);
        }

        $groups[] = new NavGroup('support', __('workspace.groups.support'), $support);

        $label = $this->accounts->hasStaffSideRole($user) ? __('workspace.panels.staff') : __('workspace.panels.account');

        return new NavPanel(NavPanel::STAFF, $label, $this->withoutEmptyGroups($groups));
    }

    /**
     * One group per enabled module, in Core > Modules order: the module home,
     * then its enabled plugins. Staff plugin destinations (Recruitment) join
     * the group of the module their routes live under.
     *
     * @param  list<SubCoreNavigation>  $moduleNavigation
     * @return list<NavGroup>
     */
    private function moduleGroups(User $user, array $moduleNavigation): array
    {
        /** @var array<string, array{key: string, heading: string, items: list<NavItem>}> $groups */
        $groups = [];

        foreach ($moduleNavigation as $navigation) {
            $groups[$this->routePrefix($navigation->subCore->routeName)] = [
                'key' => 'module.'.$navigation->subCore->key,
                'heading' => $navigation->subCore->name,
                'items' => $this->moduleItems($navigation),
            ];
        }

        foreach ($this->staffPlugins->enabledItems() as $staffItem) {
            $url = $staffItem->homeUrlFor($user);
            if ($url === null) {
                continue;
            }

            $prefix = $this->routePrefix($staffItem->routePatterns()[0] ?? '');
            $groups[$prefix] ??= $this->emptyModuleGroup($prefix);
            $groups[$prefix]['items'] = $this->mergeStaffItem($groups[$prefix]['items'], $staffItem, $url);
        }

        return array_values(array_map(
            static fn (array $group): NavGroup => new NavGroup($group['key'], $group['heading'], $group['items']),
            $groups,
        ));
    }

    /**
     * @return list<NavItem>
     */
    private function moduleItems(SubCoreNavigation $navigation): array
    {
        $subCore = $navigation->subCore;
        $prefix = $this->routePrefix($subCore->routeName);

        $items = [
            new NavItem(
                'module.'.$subCore->key.'.home',
                __('workspace.nav.service_home'),
                route($subCore->routeName),
                $subCore->icon,
                [$subCore->routeName, $prefix.'.*'],
                [$subCore->name, ...$this->words('workspace.keywords.service_home')],
            ),
        ];

        foreach ($navigation->modules as $module) {
            if (Route::has($module->routeName)) {
                $items[] = $this->pluginItem($module, $prefix);
            }
        }

        return $items;
    }

    private function pluginItem(ModuleNavigationItem $module, string $prefix): NavItem
    {
        $routeBase = str($module->routeName)->beforeLast('.')->toString();

        return new NavItem(
            'module.'.$module->subCoreKey.'.'.$module->moduleKey,
            $module->label,
            route($module->routeName),
            $module->icon,
            array_values(array_unique([
                $routeBase.'.*',
                $prefix.'.'.$module->moduleKey,
                $prefix.'.'.$module->moduleKey.'.*',
            ])),
            $this->pluginKeywords($module->moduleKey),
        );
    }

    /**
     * @param  list<NavItem>  $items
     * @return list<NavItem>
     */
    private function mergeStaffItem(array $items, StaffPluginNavigationItem $staffItem, string $url): array
    {
        $patterns = $staffItem->routePatterns();

        foreach ($items as $index => $item) {
            if (array_intersect($item->activePatterns, $patterns) !== []) {
                $items[$index] = $item->withDestination($url, $patterns);

                return $items;
            }
        }

        $items[] = new NavItem(
            'staff-plugin.'.str($staffItem->homeRouteName)->beforeLast('.')->replace('.', '-'),
            $staffItem->label,
            $url,
            $staffItem->icon,
            $patterns,
            $this->words('workspace.keywords.staff_plugin'),
        );

        return $items;
    }

    /**
     * @return array{key: string, heading: string, items: list<NavItem>}
     */
    private function emptyModuleGroup(string $prefix): array
    {
        foreach ($this->registry->subCores() as $subCore) {
            if ($this->routePrefix($subCore->routeName) === $prefix) {
                return ['key' => 'module.'.$subCore->key, 'heading' => $subCore->name, 'items' => []];
            }
        }

        return ['key' => 'module.'.$prefix, 'heading' => __('workspace.groups.services'), 'items' => []];
    }

    /**
     * @param  list<array{id: string, keywords: list<string>}>  $catalogue
     */
    private function adminPanel(User $user, array $catalogue): NavPanel
    {
        $keywords = [];
        foreach ($catalogue as $entry) {
            $keywords[$entry['id']] = [$entry['description'], ...$entry['keywords']];
        }

        $definitions = [
            'overview' => [
                ['admin.overview', __('admin.nav.control_centre'), route('admin.index'), 'layout-dashboard', ['admin.analytics.view'], ['admin.index']],
            ],
            'people' => [
                ['admin.users', __('terms.public_accounts'), route('admin.public-accounts.index'), 'user-round', ['admin.users.view'], ['admin.public-accounts.*', 'admin.users.*']],
                ['admin.public-profiles', __('terms.public_profiles'), route('admin.public-profiles.index'), 'contact', ['admin.public-profiles.view'], ['admin.public-profiles.*']],
                ['admin.staff', __('terms.staff_accounts'), route('admin.staff-accounts.index'), 'badge-check', ['admin.users.view'], ['admin.staff-accounts.*', 'admin.users.*']],
            ],
            'security' => [
                ['admin.security', __('admin.nav.security_overview'), route('admin.security.index'), 'shield', ['admin.security.view'], ['admin.security.index']],
                ['admin.audit-log', __('admin.nav.audit_log'), route('admin.security.audit-log'), 'scroll-text', ['admin.security.view'], ['admin.security.audit-log*']],
                ['admin.access', __('admin.nav.access'), route('admin.access.index'), 'shield-check', ['admin.groups.view', 'admin.roles.view', 'admin.permissions.view'], ['admin.access.*', 'admin.groups.*', 'admin.roles.*', 'admin.permissions.*']],
                ['admin.keys', __('admin.nav.keys_and_secrets'), route('admin.security.keys-and-secrets'), 'key-round', ['admin.security.view'], ['admin.security.keys-and-secrets', 'admin.security.keys-and-secrets.*']],
                ['admin.sign-in-policy', __('admin.nav.sign_in_policy'), route('admin.security.sign-in-policy'), 'lock', ['admin.security.view'], ['admin.security.sign-in-policy', 'admin.security.sign-in-policy.*']],
            ],
            'modules' => [
                ['admin.modules', __('admin.nav.modules'), route('admin.organisation-modules.index'), 'building-2', ['admin.modules.view'], ['admin.organisation-modules.*']],
                ['admin.catalogue', __('admin.nav.catalogue'), route('admin.catalogue.show'), 'library', ['admin.modules.view'], ['admin.catalogue.*']],
                ['admin.plugins', __('admin.nav.plugins'), route('admin.modules.index'), 'puzzle', ['admin.modules.view'], ['admin.modules.*']],
                ['admin.versions', __('admin.nav.versions'), route('admin.versions.index'), 'scroll-text', ['admin.modules.view'], ['admin.versions.*']],
            ],
            'communication' => [
                ['admin.emails', __('admin.nav.emails'), route('admin.emails.index'), 'mail', ['admin.emails.view'], ['admin.emails.*']],
                ['admin.emails.import', __('admin.nav.email_import'), route('admin.emails.import.index'), 'inbox', ['admin.emails.view'], ['admin.emails.import.*']],
            ],
            'forms' => [
                ['admin.forms', __('admin.nav.forms'), route('admin.forms.index'), 'file-input', ['forms.manage'], ['admin.forms.*']],
            ],
            'system' => [
                ['admin.settings', __('admin.nav.settings'), route('admin.settings.show', AdminSettingsController::TAB_GENERAL), 'settings', ['admin.settings.view'], ['admin.settings.*']],
                ['admin.maintenance', __('admin.nav.maintenance'), route('admin.maintenance.index'), 'circle-pause', ['admin.maintenance.manage'], ['admin.maintenance.*']],
            ],
            'support' => [
                ['help.admin', __('help.nav.admin_guide'), route('help.admin'), 'book-open', HelpController::ADMIN_GUIDE_ABILITIES, ['help.admin']],
            ],
        ];

        $headings = [
            'overview' => __('workspace.groups.overview'),
            'people' => __('workspace.groups.people'),
            'security' => __('workspace.groups.security'),
            'modules' => __('workspace.groups.modules'),
            'communication' => __('workspace.groups.communication'),
            'forms' => __('workspace.groups.forms'),
            'system' => __('workspace.groups.system'),
            'support' => __('workspace.groups.support'),
        ];

        $contributed = [];
        foreach ($this->adminPlugins->items() as $entry) {
            $groupKey = $entry->key;
            $contributed[$groupKey] = [[
                'admin.'.$entry->key,
                $entry->label,
                route($entry->routeName),
                $entry->icon,
                $entry->abilities,
                $entry->patterns,
            ]];
            $headings[$groupKey] = $entry->label;
            $keywords['admin.'.$entry->key] = $entry->keywords;
        }
        $systemAt = (int) array_search('system', array_keys($definitions), true);
        $definitions = array_slice($definitions, 0, $systemAt, true)
            + $contributed
            + array_slice($definitions, $systemAt, null, true);

        $groups = [];
        foreach ($definitions as $groupKey => $items) {
            $visible = [];
            foreach ($items as $definition) {
                [$key, $label, $url, $icon, $abilities, $patterns] = $definition;

                if (! $this->gate->forUser($user)->any($abilities)) {
                    continue;
                }

                $item = new NavItem($key, $label, $url, $icon, $patterns, $keywords[$key] ?? [], $definition[6] ?? []);
                if ($key === 'admin.emails.import') {
                    $item = $item->withBadge($this->importQueue->badgeCount());
                }
                $visible[] = $item;
            }

            $groups[] = new NavGroup($groupKey, $headings[$groupKey], $visible);
        }

        return new NavPanel(NavPanel::ADMIN, __('workspace.panels.admin'), $this->withoutEmptyGroups($groups));
    }

    private function publicPanel(): NavPanel
    {
        $explore = array_map(fn (PublicNavigationItem $item): NavItem => $this->publicItem($item), $this->publicPlugins->visibleTo(null));
        $explore[] = $this->bookingsItem();

        return new NavPanel(NavPanel::PUBLIC, __('workspace.panels.public'), $this->withoutEmptyGroups([
            new NavGroup('explore', __('workspace.groups.explore'), $explore),
            new NavGroup('account', __('workspace.groups.account'), array_values(array_filter([
                new NavItem('public.login', __('public.chrome.app.blade.public_login'), route('public.login'), 'log-in', ['public.login', 'password.*', 'two-factor.login'], $this->words('workspace.keywords.login')),
                $this->general->registrationOpen()
                    ? new NavItem('public.register', __('public.chrome.app.blade.register'), route('public.register'), 'user-plus', ['public.register'], $this->words('workspace.keywords.register'))
                    : null,
            ]))),
            new NavGroup('support', __('workspace.groups.support'), [
                new NavItem('help', __('public.chrome.app.blade.help'), route('help'), 'circle-help', ['help'], $this->words('workspace.keywords.help')),
                new NavItem('change-log', __('workspace.nav.change_log'), route('change-log.index'), 'scroll-text', ['change-log.*'], $this->words('workspace.keywords.change_log')),
            ]),
        ]));
    }

    private function bookingsItem(): NavItem
    {
        return new NavItem('bookings', __('bookings.nav'), route('bookings.index'), 'calendar', ['bookings.*'], $this->words('bookings.keywords'));
    }

    private function publicItem(PublicNavigationItem $item): NavItem
    {
        return new NavItem(
            'public-plugin.'.str($item->routeName)->replace('.', '-'),
            $item->label,
            route($item->routeName),
            $item->icon,
            [$item->routeIsPattern],
            $this->pluginKeywords(str($item->routeIsPattern)->before('.')->toString()),
        );
    }

    /**
     * The most specific matching route pattern wins, so a plugin route beats
     * its module prefix. Pages never pass an active key.
     *
     * @param  array<string, NavPanel>  $panels
     * @return array{0: string, 1: ?string}
     */
    /**
     * @param  array<string, NavPanel>  $panels
     * @param  list<MegaMenuTopItem>  $topItems
     * @return array{0: string, 1: ?string}
     */
    private function resolveActive(array $panels, Request $request, ?User $user, array $topItems = []): array
    {
        $route = $request->route();
        $routeName = $route?->getName();
        $best = null;

        if (is_string($routeName)) {
            $query = ['account_type' => $this->accountTypeFor($request)];

            foreach ($panels as $panelKey => $panel) {
                foreach ($panel->items() as $item) {
                    $score = $this->matchScore($item, $routeName, $query);
                    if ($score !== null && ($best === null || $score > $best[2])) {
                        $best = [$panelKey, $item->key, $score];
                    }
                }
            }

            $panelForTop = match (true) {
                $best !== null => $best[0],
                $user === null => NavPanel::PUBLIC,
                str_starts_with($routeName, 'admin.') => NavPanel::ADMIN,
                default => NavPanel::STAFF,
            };

            foreach ($topItems as $top) {
                foreach ($top->items() as $item) {
                    $score = $this->matchScore($item, $routeName, $query);
                    if ($score !== null && ($best === null || $score > $best[2])) {
                        $best = [$panelForTop, $item->key, $score];
                    }
                }
            }
        }

        if ($best !== null) {
            return [$best[0], $best[1]];
        }

        $fallback = match (true) {
            $user === null => NavPanel::PUBLIC,
            is_string($routeName) && str_starts_with($routeName, 'admin.') && isset($panels[NavPanel::ADMIN]) => NavPanel::ADMIN,
            default => NavPanel::STAFF,
        };

        return [isset($panels[$fallback]) ? $fallback : (array_key_first($panels) ?? $fallback), null];
    }

    /**
     * @param  array<string, ?string>  $query
     */
    private function matchScore(NavItem $item, string $routeName, array $query): ?int
    {
        $bonus = 0;
        foreach ($item->activeQuery as $key => $value) {
            $current = $query[$key] ?? null;
            if ($current === null) {
                continue;
            }

            if ($current !== $value) {
                return null;
            }

            $bonus += 1000;
        }

        $best = null;
        foreach ($item->activePatterns as $pattern) {
            if (! str($routeName)->is($pattern)) {
                continue;
            }

            $score = strlen(rtrim($pattern, '*')) * 2 + (str_contains($pattern, '*') ? 0 : 1);
            $best = max($best ?? 0, $score);
        }

        return $best === null ? null : $best + $bonus;
    }

    private function accountTypeFor(Request $request): ?string
    {
        $type = $request->query('account_type');
        if ($type === 'public' || $type === 'staff') {
            return $type;
        }

        $subject = $request->route('user');

        return $subject instanceof User ? ($this->isStaffAccount($subject) ? 'staff' : 'public') : null;
    }

    /**
     * Same split as the Admin users list (#492). The signed-in user's own
     * staff links use hasStaffSideRole() instead, matching their route gates.
     */
    private function isStaffAccount(User $user): bool
    {
        return $this->accounts->isStaffSide($user);
    }

    /**
     * @param  list<SubCoreNavigation>  $moduleNavigation
     * @param  array<string, NavPanel>  $panels
     * @return list<QuickAction>
     */
    private function quickActions(User $user, array $moduleNavigation, array $panels, string $currentPanelKey): array
    {
        $actions = [];

        foreach ($moduleNavigation as $navigation) {
            foreach ($navigation->modules as $module) {
                if (! Route::has($module->routeName) || ! $user->can($module->subCoreKey.'.'.$module->moduleKey.'.create')) {
                    continue;
                }

                $actions[] = new QuickAction(
                    'create.'.$module->subCoreKey.'.'.$module->moduleKey,
                    $this->createLabel($module),
                    $module->createUrl(),
                    'circle-plus',
                    $navigation->subCore->name,
                    ['new', 'add', 'create', $module->label, ...$this->pluginKeywords($module->moduleKey)],
                );
            }
        }

        // Panel-switch quick actions retired with the Staff|Admin chrome (#1045).
        // View site removed in #1084; member-menu staff/admin switch remains #1056.

        $actions[] = new QuickAction('account', __('workspace.quick.your_account'), route('account.show'), 'circle-user-round', '', $this->words('workspace.keywords.profile'));
        $actions[] = new QuickAction('tour.restart', __('tour.restart'), route('dashboard', [GuidedTour::RESTART_QUERY => 1]), 'compass', '', $this->words('tour.keywords'));

        return $actions;
    }

    private function createLabel(ModuleNavigationItem $module): string
    {
        $key = 'workspace.quick.create.'.$module->moduleKey;
        $label = __($key);

        return $label === $key ? __('workspace.quick.create.default', ['item' => $module->label]) : $label;
    }

    /**
     * Plugin settings pages from the Admin search catalogue, so the palette
     * still finds them now the separate Admin search box is gone.
     *
     * @param  list<array{id: string, label: string, description: string, url: string, keywords: list<string>, group: string}>  $catalogue
     * @return list<array{id: string, label: string, section: string, url: string, icon: string, keywords: string}>
     */
    private function settingsCommands(array $catalogue): array
    {
        $commands = [];

        foreach ($catalogue as $entry) {
            if ($entry['group'] === 'admin') {
                continue;
            }

            $commands[] = [
                'id' => 'search:'.$entry['id'],
                'label' => $this->settingsPaletteLabel($entry),
                'section' => __('workspace.panels.admin').' · '.__('workspace.palette.settings_section'),
                'url' => $entry['url'],
                'icon' => $entry['group'] === 'plugin' ? 'puzzle' : 'settings',
                'keywords' => implode(' ', [$entry['description'], ...$entry['keywords']]),
            ];
        }

        return $commands;
    }

    /**
     * @param  array{id: string, label: string, description: string, url: string, keywords: list<string>, group: string}  $entry
     */
    private function settingsPaletteLabel(array $entry): string
    {
        if ($entry['group'] !== 'settings' || ! preg_match('/^settings\.([^.]+)\./', $entry['id'], $matches)) {
            return $entry['label'];
        }

        $moduleLabel = $this->registry->subCores()[$matches[1]]->name
            ?? str($matches[1])->headline()->toString();

        return $moduleLabel.' — '.$entry['label'];
    }

    /**
     * @param  list<NavGroup>  $groups
     * @return list<NavGroup>
     */
    private function withoutEmptyGroups(array $groups): array
    {
        return array_values(array_filter($groups, static fn (NavGroup $group): bool => ! $group->isEmpty()));
    }

    private function routePrefix(string $routeName): string
    {
        return str($routeName)->before('.')->toString();
    }

    /**
     * @return list<string>
     */
    private function pluginKeywords(string $slug): array
    {
        return $this->plugins->has($slug) ? $this->plugins->plugin($slug)->keywords() : [];
    }

    /**
     * @return list<string>
     */
    private function words(string $key): array
    {
        $value = __($key);

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }
}

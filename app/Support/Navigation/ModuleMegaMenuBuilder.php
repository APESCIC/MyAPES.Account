<?php

namespace App\Support\Navigation;

use App\Contracts\ModuleRegistry;
use App\Core\Access\GroupAccessMatrix;
use App\Core\Accounts\AccountClassifier;
use App\Core\Accounts\User;
use App\Core\Extensions\Modules\ModulePackageRegistry;
use App\Core\Extensions\Navigation\StaffPluginNavigationRegistry;
use App\Core\Extensions\Plugins\PluginManifest;
use App\Core\Extensions\Plugins\PluginMenuAction;
use App\Core\Extensions\Plugins\PluginRegistry;
use App\Modules\SubCoreDefinition;
use App\Modules\SubCoreNavigation;
use App\Services\ModuleCatalogueProjection;
use App\Services\ModuleSettingsService;
use App\Services\ServiceEntitlement;
use App\Support\WorkbenchQueues;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Builds one top mega-menu per organisation with For you / Staff / Admin groups (#1051).
 *
 * Plugin {@see PluginManifest::menuActionsFor} supply the items; public actions land in
 * For you, staff actions in Staff. Empty groups are omitted.
 */
final class ModuleMegaMenuBuilder
{
    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly PluginRegistry $plugins,
        private readonly ModulePackageRegistry $modulePackages,
        private readonly ModuleCatalogueProjection $projection,
        private readonly NavigationPermissionCache $permissions,
        private readonly ServiceEntitlement $entitlement,
        private readonly GroupAccessMatrix $groupAccess,
        private readonly AccountClassifier $accounts,
        private readonly StaffPluginNavigationRegistry $staffPlugins,
        private readonly ModuleSettingsService $moduleSettings,
        private readonly Request $request,
    ) {}

    /**
     * @param  list<SubCoreNavigation>  $moduleNavigation
     * @return list<MegaMenuTopItem>
     */
    public function forAudience(User $user, array $moduleNavigation, string $audience): array
    {
        $enabled = array_flip($this->projection->enabledInstanceKeys());
        $items = [];
        $seenKeys = [];

        foreach ($moduleNavigation as $navigation) {
            $subCore = $navigation->subCore;
            if (! $this->modulePackages->isEnabled($subCore->key)) {
                continue;
            }

            $top = $this->buildModuleItem($user, $subCore, $audience, $enabled);
            if ($top === null || $top->isEmpty()) {
                continue;
            }

            $items[] = $top;
            $seenKeys[$subCore->key] = true;
        }

        foreach ($this->registry->subCores() as $subCore) {
            if (isset($seenKeys[$subCore->key]) || ! $this->modulePackages->isEnabled($subCore->key)) {
                continue;
            }

            $top = $this->buildModuleItem($user, $subCore, $audience, $enabled);
            if ($top === null || $top->isEmpty()) {
                continue;
            }

            $items[] = $top;
        }

        usort(
            $items,
            function (MegaMenuTopItem $left, MegaMenuTopItem $right): int {
                $leftOrder = $this->registry->subCore(str_replace('module.', '', $left->key))->navigationOrder;
                $rightOrder = $this->registry->subCore(str_replace('module.', '', $right->key))->navigationOrder;

                return $leftOrder <=> $rightOrder;
            },
        );

        return $items;
    }

    /**
     * @param  array<string, int>  $enabled
     */
    private function buildModuleItem(
        User $user,
        SubCoreDefinition $subCore,
        string $audience,
        array $enabled,
    ): ?MegaMenuTopItem {
        if (! Route::has($subCore->routeName)) {
            return null;
        }

        if (! $this->entitlement->allows($user, $subCore->key, $this->request)) {
            return null;
        }

        $prefix = str($subCore->routeName)->before('.')->toString();
        $includeStaff = $audience === PluginMenuAction::AUDIENCE_STAFF
            && $this->accounts->hasStaffSideRole($user);

        $forYou = $this->collectAudienceItems(
            $user,
            $subCore,
            PluginMenuAction::AUDIENCE_PUBLIC,
            $enabled,
            $prefix,
        );

        $overview = new NavItem(
            'module.'.$subCore->key.'.overview',
            __('workspace.nav.overview'),
            route($subCore->routeName),
            $subCore->icon,
            [$subCore->routeName, $prefix.'.*'],
            [$subCore->name, 'overview', 'home'],
            description: __('workspace.nav.overview_description', ['module' => $subCore->name]),
        );
        array_unshift($forYou, $overview);

        if ($audience === PluginMenuAction::AUDIENCE_PUBLIC) {
            $booking = $this->publicBookingItem($subCore->key);
            if ($booking !== null) {
                $forYou[] = $booking;
            }
        }

        $staff = $includeStaff
            ? $this->collectAudienceItems(
                $user,
                $subCore,
                PluginMenuAction::AUDIENCE_STAFF,
                $enabled,
                $prefix,
            )
            : [];

        if ($includeStaff) {
            $staff = $this->mergeStaffPluginItems($user, $subCore, $prefix, $staff);

            if (WorkbenchQueues::hasAccess($user)) {
                array_unshift($staff, new NavItem(
                    'module.'.$subCore->key.'.workbench',
                    __('workspace.nav.workbench'),
                    route('dashboard'),
                    'compass',
                    ['dashboard'],
                    ['workbench', 'queue', 'attention'],
                ));
            }
        }

        // Org-specific Admin groups are filled by later work (#1054); omit when empty.
        $admin = [];

        $groups = [];
        if ($forYou !== []) {
            $groups[] = new NavGroup('for_you', __('workspace.groups.for_you'), $this->uniqueByUrl($forYou));
        }
        if ($staff !== []) {
            $groups[] = new NavGroup('staff', __('workspace.groups.staff'), $this->uniqueByUrl($staff));
        }
        if ($admin !== []) {
            $groups[] = new NavGroup('admin', __('workspace.groups.org_admin'), $this->uniqueByUrl($admin));
        }

        if ($groups === []) {
            return null;
        }

        $orgLabel = $this->organisationLabel($subCore->key, $subCore->name);

        $top = new MegaMenuTopItem(
            'module.'.$subCore->key,
            $orgLabel,
            $subCore->icon,
            route($subCore->routeName),
            $groups,
            [$subCore->routeName, $prefix.'.*'],
            $subCore->description,
            $orgLabel,
        );

        return $top->isEmpty() ? null : $top;
    }

    /**
     * @param  array<string, int>  $enabled
     * @return list<NavItem>
     */
    private function collectAudienceItems(
        User $user,
        SubCoreDefinition $subCore,
        string $actionAudience,
        array $enabled,
        string $prefix,
    ): array {
        $items = [];
        $seen = [];

        foreach ($this->registry->shippedInstances() as $instance) {
            if ($instance->subCore->key !== $subCore->key || ! isset($enabled[$instance->key()])) {
                continue;
            }

            $plugin = $this->plugins->plugin($instance->module->key);
            $actions = $this->visibleActions($user, $plugin, $subCore->key, $actionAudience, $instance->key());

            foreach ($actions as $action) {
                if (! Route::has($action->routeName)) {
                    continue;
                }

                $dedupe = $action->routeName.'|'.($action->anchor ?? '');
                if (isset($seen[$dedupe])) {
                    continue;
                }
                $seen[$dedupe] = true;

                $routeBase = str($action->routeName)->beforeLast('.')->toString();
                $label = $this->actionLabel($action, $plugin);

                $items[] = new NavItem(
                    'module.'.$subCore->key.'.'.$plugin->slug.'.'.$actionAudience.'.'.$action->order,
                    $label,
                    $action->url(),
                    $action->icon,
                    array_values(array_unique([
                        $routeBase.'.*',
                        $prefix.'.'.$plugin->slug,
                        $prefix.'.'.$plugin->slug.'.*',
                    ])),
                    [$plugin->label(), $subCore->name, $label],
                    description: $this->actionDescription($action),
                );
            }
        }

        usort(
            $items,
            static fn (NavItem $left, NavItem $right): int => $left->label <=> $right->label,
        );

        return $items;
    }

    /**
     * @return list<PluginMenuAction>
     */
    private function visibleActions(
        User $user,
        PluginManifest $plugin,
        string $moduleSlug,
        string $audience,
        string $instanceKey,
    ): array {
        $actions = $plugin->menuActionsFor($moduleSlug, $audience);
        $visible = [];

        foreach ($actions as $action) {
            if (! $this->canUse($user, $instanceKey, $action->requiredAbility, $audience)) {
                continue;
            }

            // Public Open roles tracks the board toggle (#1053).
            if ($action->routeName === 'recruitment.index'
                && ! $this->moduleSettings->recruitmentPublicBoardEnabled()) {
                continue;
            }

            if ($action->visibleWhen !== null && ! ($action->visibleWhen)($user)) {
                continue;
            }

            $visible[] = $action;
        }

        return $visible;
    }

    /**
     * Staff-plugin primary destinations (e.g. Recruitment manage) land in the
     * organisation Staff group alongside menuActions (#1053 / #1059).
     *
     * @param  list<NavItem>  $items
     * @return list<NavItem>
     */
    private function mergeStaffPluginItems(
        User $user,
        SubCoreDefinition $subCore,
        string $prefix,
        array $items,
    ): array {
        foreach ($this->staffPlugins->enabledItems() as $staffItem) {
            $url = $staffItem->homeUrlFor($user);
            if ($url === null) {
                continue;
            }

            $patterns = $staffItem->routePatterns();
            $itemPrefix = str($patterns[0] ?? '')->before('.')->toString();
            if ($itemPrefix !== $prefix) {
                continue;
            }

            $key = 'staff-plugin.'.str($staffItem->homeRouteName)->beforeLast('.')->replace('.', '-');
            foreach ($items as $existing) {
                if ($existing->url === $url || $existing->key === $key) {
                    continue 2;
                }
            }

            $items[] = new NavItem(
                $key,
                $staffItem->label,
                $url,
                $staffItem->icon,
                $patterns,
                [$staffItem->label, $subCore->name],
            );
        }

        usort(
            $items,
            static fn (NavItem $left, NavItem $right): int => $left->label <=> $right->label,
        );

        return $items;
    }

    private function canUse(
        User $user,
        string $instanceKey,
        ?string $requiredAbility,
        string $audience,
    ): bool {
        [$subCore, $module] = explode(':', $instanceKey, 2);

        if ($this->groupAccess->denies($user, $subCore, $module)) {
            return false;
        }

        if ($requiredAbility !== null) {
            return $this->permissions->can($user, "{$subCore}.{$module}.{$requiredAbility}");
        }

        // Ungated public actions (e.g. Recruitment Open roles) stay visible to
        // any signed-in user who can see the organisation menu (#1053).
        if ($audience === PluginMenuAction::AUDIENCE_PUBLIC) {
            return true;
        }

        return $this->permissions->can($user, "{$subCore}.{$module}.view-all")
            || $this->permissions->can($user, "{$subCore}.{$module}.view-own");
    }

    private function publicBookingItem(string $moduleSlug): ?NavItem
    {
        $page = match ($moduleSlug) {
            'apes-cic' => 'apes',
            'shelter-rescue' => 'shelter-and-rescue',
            'pet-care-clinic' => 'pet-care-clinic',
            default => null,
        };

        if ($page === null || ! Route::has('bookings.show')) {
            return null;
        }

        return new NavItem(
            'module.'.$moduleSlug.'.bookings',
            __('workspace.mega.book_appointment'),
            route('bookings.show', $page),
            'calendar',
            ['bookings.show', 'bookings.*'],
            $this->bookingKeywords($page),
        );
    }

    /**
     * @return list<string>
     */
    private function bookingKeywords(string $page): array
    {
        $keywords = __('bookings.keywords');

        return is_array($keywords) ? array_values(array_filter($keywords, 'is_string')) : [];
    }

    /**
     * @param  list<NavItem>  $items
     * @return list<NavItem>
     */
    private function uniqueByUrl(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            if (isset($seen[$item->url])) {
                continue;
            }
            $seen[$item->url] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    private function organisationLabel(string $key, string $fallback): string
    {
        return match ($key) {
            'apes-cic' => __('workspace.nav.org.apes-cic'),
            'shelter-rescue' => __('workspace.nav.org.shelter-rescue'),
            'pet-care-clinic' => __('workspace.nav.org.pet-care-clinic'),
            default => $fallback,
        };
    }

    private function actionLabel(PluginMenuAction $action, PluginManifest $plugin): string
    {
        if ($action->labelKey !== null && $action->labelKey !== '') {
            $translated = __($action->labelKey);
            if ($translated !== $action->labelKey) {
                return $translated;
            }
        }

        if ($action->audience === PluginMenuAction::AUDIENCE_PUBLIC) {
            return $action->label;
        }

        if ($action->anchor === '#create') {
            return __('workspace.mega.create', ['plugin' => $plugin->label()]);
        }

        if (str_ends_with($action->routeName, '.index') && ($action->anchor === null || $action->anchor === '')) {
            return __('workspace.mega.view', ['plugin' => $plugin->label()]);
        }

        return $action->label;
    }

    private function actionDescription(PluginMenuAction $action): ?string
    {
        if ($action->descriptionKey !== null && $action->descriptionKey !== '') {
            $translated = __($action->descriptionKey);
            if ($translated !== $action->descriptionKey) {
                return $translated;
            }
        }

        return $action->description;
    }
}

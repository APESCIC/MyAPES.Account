<?php

namespace App\Support\Navigation;

/**
 * Navigation resolved for one user and request (#384): the panels they may
 * use, the current panel, group and item, and the command palette entries.
 */
final readonly class WorkspaceMenu
{
    /**
     * @param  array<string, NavPanel>  $panels  keyed by NavPanel::STAFF / ADMIN / PUBLIC
     * @param  list<QuickAction>  $quickActions
     * @param  list<array{id: string, label: string, section: string, url: string, icon: string, keywords: string}>  $extraCommands
     * @param  list<MegaMenuTopItem>  $topItems  module mega menus for the top bar (#885)
     * @param  list<NavItem>  $userMenuItems  avatar menu links (#888)
     * @param  list<NavItem>  $simpleLinks  signed-out plain links (#889)
     */
    public function __construct(
        public array $panels,
        public string $currentPanelKey,
        public ?string $activeItemKey,
        public array $quickActions = [],
        public array $extraCommands = [],
        public ?DockUser $user = null,
        public array $topItems = [],
        public array $userMenuItems = [],
        public array $simpleLinks = [],
    ) {}

    public function activeTopItem(): ?MegaMenuTopItem
    {
        if ($this->activeItemKey === null) {
            return null;
        }

        $active = $this->activeItem();
        $activeUrl = $active?->url;
        $activePatterns = $active?->activePatterns ?? [];

        foreach ($this->topItems as $top) {
            if ($top->key === $this->activeItemKey) {
                return $top;
            }

            foreach ($top->items() as $item) {
                if ($item->key === $this->activeItemKey) {
                    return $top;
                }

                // Panel and mega items can share a route with different keys; light the
                // trigger when the URL or active patterns match (#1018 review).
                if ($activeUrl !== null && $item->url === $activeUrl) {
                    return $top;
                }

                if ($activePatterns !== [] && array_intersect($item->activePatterns, $activePatterns) !== []) {
                    return $top;
                }
            }
        }

        return null;
    }

    public function panel(string $key): ?NavPanel
    {
        return $this->panels[$key] ?? null;
    }

    public function currentPanel(): ?NavPanel
    {
        return $this->panel($this->currentPanelKey);
    }

    /**
     * Staff | Admin panel switch is retired (#1045): Admin is entered from the user menu only.
     */
    public function showsPanelSwitch(): bool
    {
        return false;
    }

    /**
     * @return list<NavPanel>
     */
    public function switchablePanels(): array
    {
        if (! $this->showsPanelSwitch()) {
            return [];
        }

        return [$this->panels[NavPanel::STAFF], $this->panels[NavPanel::ADMIN]];
    }

    public function activeItem(): ?NavItem
    {
        if ($this->activeItemKey === null) {
            return null;
        }

        foreach ($this->currentPanel()?->items() ?? [] as $item) {
            if ($item->key === $this->activeItemKey) {
                return $item;
            }
        }

        foreach ($this->topItems as $top) {
            foreach ($top->items() as $item) {
                if ($item->key === $this->activeItemKey) {
                    return $item;
                }
            }
        }

        return null;
    }

    public function activeGroup(): ?NavGroup
    {
        foreach ($this->currentPanel()?->groups ?? [] as $group) {
            foreach ($group->items as $item) {
                if ($item->key === $this->activeItemKey) {
                    return $group;
                }
            }
        }

        foreach ($this->topItems as $top) {
            foreach ($top->groups as $group) {
                foreach ($group->items as $item) {
                    if ($item->key === $this->activeItemKey) {
                        return $group;
                    }
                }
            }
        }

        return null;
    }

    public function isActive(NavItem $item): bool
    {
        if ($this->activeItemKey === null) {
            return false;
        }

        if ($item->key === $this->activeItemKey) {
            return true;
        }

        $active = $this->activeItem();

        return $active !== null && $item->url === $active->url;
    }

    /**
     * Panel › Group › Item › Page. The group is dropped when it repeats the
     * item, and the page crumb only appears when it differs from the item.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public function breadcrumb(?string $pageTitle = null): array
    {
        $panel = $this->currentPanel();
        if ($panel === null) {
            return [];
        }

        $crumbs = [['label' => $panel->label, 'url' => $panel->home()?->url]];
        $top = $this->activeTopItem();
        $group = $this->activeGroup();
        $item = $this->activeItem();

        // Top megas (e.g. Clients) must appear as Staff → Clients (#1089).
        if ($top !== null) {
            $crumbs[] = ['label' => $top->label, 'url' => $top->url];
        } elseif ($group !== null && $item !== null && $group->heading !== $item->label) {
            $crumbs[] = ['label' => $group->heading, 'url' => $group->items[0]->url];
        }

        if ($item !== null && ($top === null || ($item->label !== $top->label && $item->url !== $top->url))) {
            $crumbs[] = ['label' => $item->label, 'url' => $item->url];
        }

        $pageTitle = trim((string) $pageTitle);
        if ($pageTitle !== '' && $pageTitle !== ($item?->label ?? '') && $pageTitle !== ($top?->label ?? '')) {
            $crumbs[] = ['label' => $pageTitle, 'url' => null];
        }

        $last = array_key_last($crumbs);
        $crumbs[$last]['url'] = null;

        return $crumbs;
    }

    /**
     * Everything the palette may jump to: quick actions first, then every
     * permitted nav item, then extra entries such as plugin settings.
     *
     * @return list<array{id: string, label: string, section: string, url: string, icon: string, keywords: string}>
     */
    public function paletteCommands(): array
    {
        $commands = [];
        $quickSection = __('workspace.palette.quick_actions');

        foreach ($this->quickActions as $action) {
            $commands[] = [
                'id' => 'action:'.$action->key,
                'label' => $action->label,
                'section' => $action->context === '' ? $quickSection : $quickSection.' · '.$action->context,
                'url' => $action->url,
                'icon' => $action->icon,
                'keywords' => implode(' ', $action->keywords),
            ];
        }

        // Signed-in palette follows the four top menus (#1057). Drawer panels stay
        // for guests / legacy breadcrumbs only when no top megas are present.
        if ($this->topItems !== []) {
            foreach ($this->topItems as $top) {
                foreach ($top->groups as $group) {
                    foreach ($group->items as $item) {
                        $commands[] = [
                            'id' => 'top:'.$item->key,
                            'label' => $this->paletteNavLabel($top->label, $item->label),
                            'section' => $top->label.' · '.$group->heading,
                            'url' => $item->url,
                            'icon' => $item->icon,
                            'keywords' => implode(' ', [$top->label, $group->heading, ...$item->keywords]),
                        ];
                    }
                }
            }
        } else {
            foreach ($this->panels as $panel) {
                foreach ($panel->groups as $group) {
                    foreach ($group->items as $item) {
                        $commands[] = [
                            'id' => $panel->key.':'.$item->key,
                            'label' => $this->paletteNavLabel($group->heading, $item->label),
                            'section' => $panel->label.' · '.$group->heading,
                            'url' => $item->url,
                            'icon' => $item->icon,
                            'keywords' => implode(' ', [$panel->label, $group->heading, ...$item->keywords]),
                        ];
                    }
                }
            }
        }

        return [...$commands, ...$this->extraCommands];
    }

    /**
     * Palette rows show the label on its own; prefix with the module or group so
     * repeated names such as Tickets stay distinct (#895).
     */
    private function paletteNavLabel(string $module, string $itemLabel): string
    {
        return $module === '' ? $itemLabel : $module.' — '.$itemLabel;
    }
}

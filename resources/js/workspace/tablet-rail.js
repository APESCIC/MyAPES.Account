import { createIcons } from 'lucide';

const STORAGE_KEY = 'myapes-tablet-rail-collapsed';
const TABLET_MIN = '(min-width: 48rem)';
const DESKTOP_MIN = '(min-width: 64rem)';

/**
 * Collapsible tablet icon rail (#1068). Collapse state lasts for the session.
 */
export const initWorkspaceTabletRail = ({ icons, createElement } = {}) => {
    const rail = document.querySelector('[data-workspace-tablet-rail]');

    if (!rail) {
        return { setCollapsed() {} };
    }

    const toggle = rail.querySelector('[data-workspace-tablet-toggle]');
    const collapseIcon = rail.querySelector('[data-tablet-icon-collapse]');
    const expandIcon = rail.querySelector('[data-tablet-icon-expand]');
    const tablet = window.matchMedia(TABLET_MIN);
    const desktop = window.matchMedia(DESKTOP_MIN);

    const refreshIcons = () => {
        if (icons && createElement) {
            createIcons({ icons, attrs: { 'aria-hidden': 'true' } });
        }
    };

    const readCollapsed = () => {
        try {
            return sessionStorage.getItem(STORAGE_KEY) === '1';
        } catch {
            return false;
        }
    };

    const writeCollapsed = (collapsed) => {
        try {
            sessionStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        } catch {
            // Session storage may be unavailable; the toggle still works for this page.
        }
    };

    const setCollapsed = (collapsed) => {
        rail.dataset.collapsed = collapsed ? 'true' : 'false';

        if (toggle instanceof HTMLElement) {
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggle.setAttribute(
                'aria-label',
                collapsed
                    ? (toggle.dataset.labelExpand || 'Expand menu rail')
                    : (toggle.dataset.labelCollapse || 'Collapse menu rail'),
            );
        }

        if (collapseIcon instanceof HTMLElement) {
            collapseIcon.hidden = collapsed;
        }

        if (expandIcon instanceof HTMLElement) {
            expandIcon.hidden = !collapsed;
        }

        writeCollapsed(collapsed);
        refreshIcons();
    };

    setCollapsed(readCollapsed());

    toggle?.addEventListener('click', () => {
        setCollapsed(rail.dataset.collapsed !== 'true');
    });

    const showPanel = (key) => {
        for (const panel of rail.querySelectorAll('[data-workspace-tablet-panel]')) {
            panel.hidden = panel.getAttribute('data-workspace-tablet-panel') !== key;
        }

        for (const tab of rail.querySelectorAll('[data-workspace-tablet-tab]')) {
            const active = tab.getAttribute('data-workspace-tablet-tab') === key;
            tab.setAttribute('aria-expanded', active ? 'true' : 'false');
            if (active) {
                tab.setAttribute('data-active', 'true');
            } else {
                tab.removeAttribute('data-active');
            }
        }

        if (rail.dataset.collapsed === 'true') {
            setCollapsed(false);
        }
    };

    rail.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-workspace-tablet-tab]');
        if (!(tab instanceof HTMLElement) || !rail.contains(tab)) {
            return;
        }

        showPanel(tab.getAttribute('data-workspace-tablet-tab') ?? '');
    });

    const syncVisibility = () => {
        const onTablet = tablet.matches && !desktop.matches;
        rail.hidden = !onTablet;
    };

    syncVisibility();
    tablet.addEventListener('change', syncVisibility);
    desktop.addEventListener('change', syncVisibility);

    return { setCollapsed };
};

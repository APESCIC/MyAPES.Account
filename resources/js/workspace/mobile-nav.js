import { createIcons } from 'lucide';
import { trapDialog } from './dialog-focus.js';

const SLIDE_MS = 200;
const TABLET_QUERY = '(min-width: 48rem)';
const DESKTOP_QUERY = '(min-width: 64rem)';

/**
 * Phone bottom tabs + sheet (#1063). Opens one menu sheet from the four topItems.
 */
export const initWorkspaceMobileNav = ({ icons, createElement, onOpen } = {}) => {
    const tabs = document.querySelector('[data-workspace-mobile-tabs]');
    const overlay = document.querySelector('[data-workspace-mobile-sheet]');
    const page = document.querySelector('[data-workspace-page]');

    if (!tabs || !overlay) {
        return { close() {}, isOpen: () => false };
    }

    const tablet = window.matchMedia(TABLET_QUERY);
    const desktop = window.matchMedia(DESKTOP_QUERY);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let release = null;
    let hideTimer = null;
    let openKey = null;

    const tabButtons = () => Array.from(tabs.querySelectorAll('[data-workspace-mobile-tab]'));
    const panels = () => Array.from(overlay.querySelectorAll('[data-workspace-mobile-panel]'));

    const refreshIcons = () => {
        if (icons && createElement) {
            createIcons({ icons, attrs: { 'aria-hidden': 'true' } });
        }
    };

    const close = ({ restoreFocus = true } = {}) => {
        if (release === null) {
            return;
        }

        release({ restoreFocus });
        release = null;
        openKey = null;

        for (const button of tabButtons()) {
            button.setAttribute('aria-expanded', 'false');
        }

        overlay.dataset.state = 'closed';

        const finish = () => {
            overlay.hidden = true;
            for (const panel of panels()) {
                panel.hidden = true;
            }
        };

        if (reducedMotion.matches) {
            finish();
        } else {
            hideTimer = window.setTimeout(finish, SLIDE_MS);
        }
    };

    const open = (key) => {
        if (tablet.matches || desktop.matches) {
            return;
        }

        const panel = overlay.querySelector(`[data-workspace-mobile-panel="${CSS.escape(key)}"]`);
        const trigger = tabs.querySelector(`[data-workspace-mobile-tab="${CSS.escape(key)}"]`);

        if (!panel || !trigger) {
            return;
        }

        if (release !== null && openKey === key) {
            close();

            return;
        }

        window.clearTimeout(hideTimer);

        if (release !== null) {
            release({ restoreFocus: false });
            release = null;
        }

        for (const other of panels()) {
            other.hidden = other !== panel;
        }

        for (const button of tabButtons()) {
            button.setAttribute('aria-expanded', button === trigger ? 'true' : 'false');
        }

        openKey = key;
        overlay.hidden = false;
        overlay.dataset.state = 'open';
        onOpen?.();
        refreshIcons();

        release = trapDialog(panel, {
            onClose: () => close(),
            initialFocus: '[data-workspace-mobile-close]',
            fallbackFocus: trigger,
            inert: [page, tabs],
        });
    };

    tabs.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-workspace-mobile-tab]');
        if (!(trigger instanceof HTMLElement) || !tabs.contains(trigger)) {
            return;
        }

        open(trigger.getAttribute('data-workspace-mobile-tab') ?? '');
    });

    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            close();

            return;
        }

        if (event.target.closest('[data-workspace-mobile-close]')) {
            close();
        }
    });

    const onBreakpointChange = () => {
        if (tablet.matches || desktop.matches) {
            close({ restoreFocus: false });
        }
    };

    tablet.addEventListener('change', onBreakpointChange);
    desktop.addEventListener('change', onBreakpointChange);

    return {
        close,
        isOpen: () => release !== null,
    };
};

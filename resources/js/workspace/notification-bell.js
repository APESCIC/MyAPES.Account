const bellFor = (flyout) => flyout.closest('[data-workspace-app-bar]')?.querySelector('[data-notification-bell]')
    ?? flyout.closest('[data-workspace-dock]')?.querySelector('[data-notification-bell]')
    ?? document.querySelector('[data-notification-bell]');

const supportsCssAnchor = () => typeof CSS !== 'undefined'
    && typeof CSS.supports === 'function'
    && CSS.supports('anchor-name', '--sg-notification-bell');

/**
 * Place the popover under the bell when CSS anchor positioning is unavailable (#1083).
 */
export const positionNotificationFlyout = (flyout, bell) => {
    if (!(flyout instanceof HTMLElement) || !(bell instanceof HTMLElement)) {
        return;
    }

    if (supportsCssAnchor()) {
        flyout.style.top = '';
        flyout.style.left = '';
        flyout.style.right = '';
        return;
    }

    const rect = bell.getBoundingClientRect();
    const gap = 6;
    const narrow = window.innerWidth <= 480;
    const width = narrow
        ? Math.max(0, window.innerWidth - 16)
        : Math.min(flyout.offsetWidth || 352, window.innerWidth - 16);
    let left = narrow ? 8 : rect.right - width;
    left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
    let top = rect.bottom + gap;
    const maxBottom = window.innerHeight - 8;
    const height = flyout.offsetHeight || 240;

    if (top + height > maxBottom) {
        top = Math.max(8, rect.top - height - gap);
    }

    flyout.style.top = `${Math.round(top)}px`;
    flyout.style.left = `${Math.round(left)}px`;
    flyout.style.right = 'auto';
};

/**
 * In-app notification bell popover (#801 / #1083).
 */
export const initNotificationBell = () => {
    document.addEventListener('toggle', (event) => {
        const flyout = event.target;
        if (!(flyout instanceof HTMLElement) || !flyout.matches('[data-notification-flyout]')) {
            return;
        }

        const open = event.newState === 'open';
        const bell = bellFor(flyout);
        bell?.setAttribute('aria-expanded', String(open));
        if (open) {
            positionNotificationFlyout(flyout, bell);
            flyout.querySelector('.sg-notification-list__link, .sg-btn')?.focus();
        }
    }, true);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const flyout = document.querySelector('[data-notification-flyout]:popover-open');
        if (!flyout) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        flyout.hidePopover();
        bellFor(flyout)?.focus();
    }, true);

    window.addEventListener('resize', () => {
        const flyout = document.querySelector('[data-notification-flyout]:popover-open');
        if (!flyout) {
            return;
        }

        positionNotificationFlyout(flyout, bellFor(flyout));
    });
};

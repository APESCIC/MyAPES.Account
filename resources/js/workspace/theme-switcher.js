const appearanceStorageKey = 'myapes-appearance';
const themeStorageKey = 'myapes-theme';
const guestCookieName = 'myapes-appearance';

const themeColours = {
    glassy: { light: '#d2f4fa', dark: '#0b1a1f' },
    jungle: { light: '#dceee4', dark: '#0c1a14' },
};

const normaliseSkin = (skin) => (skin === 'jungle' ? 'jungle' : 'glassy');

const normaliseAppearanceMode = (mode) => {
    if (mode === 'dark' || mode === 'system') {
        return mode;
    }

    return 'light';
};

export const resolveAppearanceMode = (mode) => {
    if (mode === 'system') {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    return mode === 'dark' ? 'dark' : 'light';
};

export const readAppearanceFromDocument = () => ({
    skin: normaliseSkin(document.documentElement.dataset.skin),
    mode: normaliseAppearanceMode(
        document.documentElement.getAttribute('data-appearance-mode')
            ?? document.documentElement.dataset.theme,
    ),
    calm: document.documentElement.hasAttribute('data-calm'),
});

const themeColorMeta = () => document.querySelector('meta[name="theme-color"]');

const syncThemeColor = (appearance) => {
    const resolved = resolveAppearanceMode(appearance.mode);
    const palette = themeColours[appearance.skin] ?? themeColours.glassy;
    const colour = palette[resolved] ?? palette.light;
    themeColorMeta()?.setAttribute('content', colour);
};

const syncAppearancePanel = (panel, appearance) => {
    panel.querySelectorAll('[data-appearance-mode-option]').forEach((input) => {
        if (input instanceof HTMLInputElement) {
            input.checked = input.value === appearance.mode;
        }
    });

    panel.querySelectorAll('[data-appearance-skin]').forEach((input) => {
        if (input instanceof HTMLInputElement) {
            input.checked = input.value === appearance.skin;
        }
    });

    const calm = panel.querySelector('[data-appearance-calm]');
    if (calm instanceof HTMLInputElement) {
        calm.checked = appearance.calm;
    }
};

const syncSwitcherUi = (appearance) => {
    for (const panel of document.querySelectorAll('[data-theme-switcher][data-appearance-panel]')) {
        syncAppearancePanel(panel, appearance);
    }
};

const syncModeToggleLabel = (button) => {
    const resolved = resolveAppearanceMode(readAppearanceFromDocument().mode);
    button.setAttribute(
        'aria-label',
        resolved === 'dark' ? 'Switch to light mode' : 'Switch to dark mode',
    );
};

const clearGuestAppearanceStorage = () => {
    try {
        localStorage.removeItem(appearanceStorageKey);
        localStorage.removeItem(themeStorageKey);
    } catch {
        // Storage may be unavailable.
    }

    try {
        document.cookie = `${guestCookieName}=;path=/;max-age=0;SameSite=Lax`;
    } catch {
        // Cookie clear is best-effort (#1131).
    }
};

const persistAuthenticatedAppearance = (appearance, root) => {
    const url = root?.dataset.themePreferenceUrl;
    if (typeof url !== 'string' || url === '' || typeof fetch !== 'function') {
        return;
    }

    const csrfToken = root.dataset.csrfToken
        ?? document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        ?? document.querySelector('input[name="_token"]')?.value
        ?? '';

    fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
            skin: appearance.skin,
            mode: appearance.mode,
            calm: appearance.calm,
        }),
    }).catch(() => {});
};

export const applyAppearance = (partial, { persist = false, sourceRoot = null } = {}) => {
    const current = readAppearanceFromDocument();
    const appearance = {
        skin: normaliseSkin(partial.skin ?? current.skin),
        mode: normaliseAppearanceMode(partial.mode ?? current.mode),
        calm: partial.calm !== undefined ? Boolean(partial.calm) : current.calm,
    };

    const resolved = resolveAppearanceMode(appearance.mode);

    document.documentElement.dataset.skin = appearance.skin;
    document.documentElement.setAttribute('data-appearance-mode', appearance.mode);
    document.documentElement.dataset.theme = resolved;
    document.documentElement.style.colorScheme = resolved;

    if (appearance.calm) {
        document.documentElement.setAttribute('data-calm', 'true');
    } else {
        document.documentElement.removeAttribute('data-calm');
    }

    syncThemeColor(appearance);
    syncSwitcherUi(appearance);

    for (const toggle of document.querySelectorAll('[data-appearance-mode-toggle]')) {
        if (toggle instanceof HTMLElement) {
            syncModeToggleLabel(toggle);
        }
    }

    if (persist) {
        const authRoot = sourceRoot instanceof HTMLElement && sourceRoot.dataset.themePreferenceUrl
            ? sourceRoot
            : document.querySelector('[data-theme-switcher][data-theme-preference-url]');

        if (authRoot instanceof HTMLElement) {
            persistAuthenticatedAppearance(appearance, authRoot);
        } else {
            // Guests no longer persist theme choices (#1131).
            clearGuestAppearanceStorage();
        }
    }

    document.dispatchEvent(new CustomEvent('appearance:change', { detail: appearance }));

    return appearance;
};

export const applyTheme = (theme, persist = false) => {
    applyAppearance({ mode: normaliseAppearanceMode(theme) }, { persist });
};

const readAppearanceFromPanel = (panel) => {
    const appearance = readAppearanceFromDocument();

    const checkedMode = panel.querySelector('[data-appearance-mode-option]:checked');
    if (checkedMode instanceof HTMLInputElement) {
        appearance.mode = normaliseAppearanceMode(checkedMode.value);
    }

    const checkedSkin = panel.querySelector('[data-appearance-skin]:checked');
    if (checkedSkin instanceof HTMLInputElement) {
        appearance.skin = normaliseSkin(checkedSkin.value);
    }

    const calm = panel.querySelector('[data-appearance-calm]');
    if (calm instanceof HTMLInputElement) {
        appearance.calm = calm.checked;
    }

    return appearance;
};

const wireAppearancePanel = (panel) => {
    const onChange = () => {
        const next = readAppearanceFromPanel(panel);
        applyAppearance(next, { persist: true, sourceRoot: panel.closest('[data-theme-switcher]') });
    };

    panel.querySelectorAll('[data-appearance-mode-option], [data-appearance-skin], [data-appearance-calm]').forEach((input) => {
        input.addEventListener('change', onChange);
    });

    document.addEventListener('appearance:change', () => {
        syncAppearancePanel(panel, readAppearanceFromDocument());
    });

    syncAppearancePanel(panel, readAppearanceFromDocument());
};

const wireModeToggle = (button) => {
    button.addEventListener('click', () => {
        const current = readAppearanceFromDocument();
        const resolved = resolveAppearanceMode(current.mode);
        const nextMode = resolved === 'dark' ? 'light' : 'dark';
        const persist = Boolean(document.querySelector('[data-theme-switcher][data-theme-preference-url]'));
        applyAppearance({ mode: nextMode }, { persist });
    });

    syncModeToggleLabel(button);
    document.addEventListener('appearance:change', () => syncModeToggleLabel(button));
};

export const initThemeSwitcher = () => {
    const appearance = readAppearanceFromDocument();
    applyAppearance(appearance);

    document.querySelectorAll('[data-theme-switcher][data-appearance-panel]').forEach((panel) => {
        wireAppearancePanel(panel);
    });

    document.querySelectorAll('[data-appearance-mode-toggle]').forEach((button) => {
        if (button instanceof HTMLElement) {
            wireModeToggle(button);
        }
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (readAppearanceFromDocument().mode !== 'system') {
            return;
        }

        applyAppearance({});
    });
};
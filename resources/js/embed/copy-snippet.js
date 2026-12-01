// Copy buttons on Admin → Forms → Embedding (#1016).
// The live region is #embed-copy-live and each button names its source with data-copy-snippet.

export const initEmbedCopyButtons = (root = document, writeText) => {
    const live = root.getElementById('embed-copy-live');

    if (!live) {
        return;
    }

    const copied = live.getAttribute('data-copied') ?? '';
    const writer = writeText === undefined ? clipboardWriter() : writeText;

    root.querySelectorAll('[data-copy-snippet]').forEach((button) => {
        button.addEventListener('click', () => {
            const sourceId = button.getAttribute('data-copy-snippet');
            const source = sourceId ? root.getElementById(sourceId) : null;

            if (!source) {
                return;
            }

            const announce = () => {
                live.textContent = copied;
            };

            if (typeof writer === 'function') {
                Promise.resolve(writer(source.value)).then(announce).catch(() => {
                    source.focus();
                    source.select();
                    announce();
                });

                return;
            }

            source.focus();
            source.select();
            announce();
        });
    });
};

const clipboardWriter = () => {
    const clipboard = globalThis.navigator?.clipboard;

    if (clipboard && typeof clipboard.writeText === 'function') {
        return (value) => clipboard.writeText(value);
    }

    return null;
};

import assert from 'node:assert/strict';
import { test } from 'node:test';

import { initEmbedCopyButtons } from './copy-snippet.js';

const harness = ({ writeText, withSource = true } = {}) => {
    const listeners = {};
    const source = {
        value: '<div data-myapes-form-embed data-public-key="tef_example"></div>',
        focused: false,
        selected: false,
        focus() {
            this.focused = true;
        },
        select() {
            this.selected = true;
        },
    };
    const live = {
        textContent: '',
        getAttribute(name) {
            return name === 'data-copied' ? 'Copied' : null;
        },
    };
    const button = {
        addEventListener(type, handler) {
            listeners[type] = handler;
        },
        getAttribute(name) {
            return name === 'data-copy-snippet' ? 'embed-script-snippet' : null;
        },
    };
    const root = {
        getElementById(id) {
            if (id === 'embed-copy-live') {
                return live;
            }

            if (id === 'embed-script-snippet' && withSource) {
                return source;
            }

            return null;
        },
        querySelectorAll() {
            return [button];
        },
    };

    initEmbedCopyButtons(root, writeText);

    return {
        live,
        source,
        click: () => listeners.click(),
    };
};

test('a successful copy announces Copied in the live region', async () => {
    let written = null;
    const { live, source, click } = harness({
        writeText: (value) => {
            written = value;

            return Promise.resolve();
        },
    });

    click();
    await Promise.resolve();

    assert.equal(written, source.value);
    assert.equal(live.textContent, 'Copied');
    assert.equal(source.focused, false);
});

test('a failed copy still announces and selects the snippet', async () => {
    const { live, source, click } = harness({
        writeText: () => Promise.reject(new Error('denied')),
    });

    click();
    await Promise.resolve();
    await Promise.resolve();

    assert.equal(source.focused, true);
    assert.equal(source.selected, true);
    assert.equal(live.textContent, 'Copied');
});

test('without a clipboard the button selects the snippet and announces', () => {
    const { live, source, click } = harness({ writeText: null });

    click();

    assert.equal(source.focused, true);
    assert.equal(source.selected, true);
    assert.equal(live.textContent, 'Copied');
});

test('a button with no matching snippet does not announce', () => {
    const { live, click } = harness({ writeText: null, withSource: false });

    click();

    assert.equal(live.textContent, '');
});

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const loader = fileURLToPath(new URL('../../../plugins/live-chat/resources/js/embed-loader.js', import.meta.url));

const element = (tag) => ({
    tag,
    attrs: {},
    style: {},
    hidden: false,
    id: '',
    title: '',
    textContent: '',
    children: [],
    listeners: {},
    setAttribute(name, value) {
        this.attrs[name] = String(value);
    },
    getAttribute(name) {
        return Object.prototype.hasOwnProperty.call(this.attrs, name) ? this.attrs[name] : null;
    },
    addEventListener(type, handler) {
        this.listeners[type] = this.listeners[type] || [];
        this.listeners[type].push(handler);
    },
    appendChild(child) {
        this.children.push(child);
        return child;
    },
    focus() {
        this.focused = true;
    },
});

const runLoader = async (fetchImpl) => {
    const created = [];
    const script = element('script');
    script.src = 'https://myaccount.example/embed/chat/loader.js';
    const head = element('head');
    const body = element('body');
    const keyListeners = [];
    const messageListeners = [];

    const context = {
        document: {
            currentScript: script,
            head,
            body,
            createElement(tag) {
                const node = element(tag);
                created.push(node);
                return node;
            },
            addEventListener(type, handler) {
                if (type === 'keydown') {
                    keyListeners.push(handler);
                }
            },
        },
        window: {
            location: { origin: 'https://www.apes.org.uk' },
            addEventListener(type, handler) {
                if (type === 'message') {
                    messageListeners.push(handler);
                }
            },
        },
        fetch: fetchImpl,
        URL,
    };

    vm.createContext(context);
    vm.runInContext(readFileSync(loader, 'utf8'), context);
    await Promise.resolve();
    await Promise.resolve();
    await Promise.resolve();

    return { created, body, head, keyListeners, messageListeners };
};

test('the live chat loader adds a launcher when config is available', async () => {
    const result = await runLoader(() => Promise.resolve({
        ok: true,
        json: () => Promise.resolve({
            available: true,
            frame_url: 'https://myaccount.example/embed/chat',
            launcher_label: 'Chat with us',
            frame_title: 'Live chat',
        }),
    }));

    const button = result.created.find((node) => node.tag === 'button');
    const frame = result.created.find((node) => node.tag === 'iframe');
    assert.equal(button.textContent, 'Chat with us');
    assert.equal(button.getAttribute('aria-expanded'), 'false');
    assert.equal(frame.hidden, true);
    assert.equal(frame.title, 'Live chat');
    assert.equal(frame.src.includes('parent_origin=https%3A%2F%2Fwww.apes.org.uk'), true);
});

test('the live chat loader adds nothing when the website is not allowed', async () => {
    const result = await runLoader(() => Promise.resolve({
        ok: false,
        json: () => Promise.resolve({ available: false }),
    }));

    assert.equal(result.created.filter((node) => node.tag === 'button' || node.tag === 'iframe').length, 0);
});

test('the live chat launcher opens and Escape closes the panel', async () => {
    const result = await runLoader(() => Promise.resolve({
        ok: true,
        json: () => Promise.resolve({
            available: true,
            frame_url: 'https://myaccount.example/embed/chat',
        }),
    }));

    const button = result.created.find((node) => node.tag === 'button');
    const frame = result.created.find((node) => node.tag === 'iframe');
    button.listeners.click[0]();
    assert.equal(frame.hidden, false);
    assert.equal(button.getAttribute('aria-expanded'), 'true');
    assert.equal(frame.focused, true);

    result.keyListeners[0]({ key: 'Escape', preventDefault() {} });
    assert.equal(frame.hidden, true);
    assert.equal(button.focused, true);
});

import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const formsLoader = fileURLToPath(new URL('../../../public/vendor/embed/embed-loader.js', import.meta.url));
const ticketsLoader = fileURLToPath(new URL('../../../public/vendor/tickets/embed-loader.js', import.meta.url));

const element = (tag) => ({
    tag,
    attrs: {},
    style: {},
    title: '',
    textContent: '',
    events: [],
    contentWindow: { tag },
    getAttribute(name) {
        return Object.prototype.hasOwnProperty.call(this.attrs, name) ? this.attrs[name] : null;
    },
    setAttribute(name, value) {
        this.attrs[name] = String(value);
    },
    appendChild(child) {
        this.children = this.children || [];
        this.children.push(child);

        return child;
    },
    dispatchEvent(event) {
        this.events.push(event);

        return true;
    },
});

const runLoader = async (file, { scriptSrc, mounts, fetchImpl }) => {
    const created = [];
    const nodes = mounts.map((attrs) => {
        const node = element('div');
        node.attrs = { ...attrs };

        return node;
    });
    const script = element('script');
    script.src = scriptSrc;
    const messageListeners = [];
    const fetchCalls = [];

    const context = {
        document: {
            readyState: 'complete',
            getElementsByTagName(tag) {
                return tag === 'script' ? [script] : [];
            },
            querySelectorAll() {
                return nodes.filter((node) => {
                    const key = node.getAttribute('data-public-key');
                    const form = node.getAttribute('data-myapes-form-embed') !== null;
                    const ticket = node.getAttribute('data-myapes-ticket-embed') !== null;

                    return Boolean(key) && (form || ticket);
                });
            },
            createElement(tag) {
                const node = element(tag);
                created.push(node);

                return node;
            },
            addEventListener() {},
        },
        window: {
            location: { origin: 'https://www.apes.org.uk' },
            addEventListener(type, handler) {
                if (type === 'message') {
                    messageListeners.push(handler);
                }
            },
        },
        fetch(url, options) {
            fetchCalls.push({ url, options });

            return fetchImpl(url, options);
        },
        CustomEvent: class CustomEvent {
            constructor(type, init = {}) {
                this.type = type;
                this.detail = init.detail;
            }
        },
    };

    vm.createContext(context);
    vm.runInContext(readFileSync(file, 'utf8'), context);
    await Promise.resolve();
    await Promise.resolve();
    await Promise.resolve();

    return {
        nodes,
        created,
        fetchCalls,
        messageListeners,
        iframes: () => created.filter((node) => node.tag === 'iframe'),
    };
};

const okFetch = () => Promise.resolve({
    ok: true,
    json: () => Promise.resolve({
        token: 'legacy token',
        form_url: 'https://myaccount.example/embed/forms/tef_example',
    }),
});

test('the forms and tickets loaders are the same script', () => {
    assert.equal(readFileSync(formsLoader, 'utf8'), readFileSync(ticketsLoader, 'utf8'));
});

test('the loader mounts a form embed and asks for a token without cookies', async () => {
    const page = await runLoader(formsLoader, {
        scriptSrc: 'https://myaccount.example/embed/forms/loader.js',
        mounts: [{
            'data-myapes-form-embed': '',
            'data-public-key': 'tef_example',
            'data-theme': 'dark',
        }],
        fetchImpl: okFetch,
    });

    assert.equal(page.fetchCalls.length, 1);
    assert.equal(page.fetchCalls[0].url, 'https://myaccount.example/embed/forms/tef_example/token');
    assert.equal(page.fetchCalls[0].options.credentials, 'omit');
    assert.equal(page.fetchCalls[0].options.headers.Accept, 'application/json');

    const iframe = page.iframes()[0];
    assert.equal(iframe.title, 'Open a ticket');
    assert.equal(iframe.getAttribute('loading'), 'lazy');
    assert.equal(
        iframe.src,
        'https://myaccount.example/embed/forms/tef_example?token=legacy%20token&parent_origin=https%3A%2F%2Fwww.apes.org.uk&theme=dark',
    );
    assert.equal(page.nodes[0].getAttribute('data-mounted'), '1');
});

test('a v0.69.0 ticket placeholder still loads from the tickets loader', async () => {
    const page = await runLoader(ticketsLoader, {
        scriptSrc: 'https://myaccount.example/embed/tickets/loader.js',
        mounts: [{
            'data-myapes-ticket-embed': '',
            'data-public-key': 'tef_v0690',
        }],
        fetchImpl: () => Promise.resolve({
            ok: true,
            json: () => Promise.resolve({
                token: 'old',
                form_url: 'https://myaccount.example/embed/tickets/tef_v0690',
            }),
        }),
    });

    assert.equal(page.fetchCalls[0].url, 'https://myaccount.example/embed/tickets/tef_v0690/token');
    assert.equal(
        page.iframes()[0].src,
        'https://myaccount.example/embed/tickets/tef_v0690?token=old&parent_origin=https%3A%2F%2Fwww.apes.org.uk',
    );
});

test('height messages resize the frame and a submit notifies the page', async () => {
    const page = await runLoader(formsLoader, {
        scriptSrc: 'https://myaccount.example/embed/forms/loader.js',
        mounts: [{
            'data-myapes-form-embed': '',
            'data-public-key': 'tef_example',
        }],
        fetchImpl: okFetch,
    });
    const iframe = page.iframes()[0];
    const deliver = (data, source = iframe.contentWindow) => {
        page.messageListeners.forEach((listener) => listener({ data, source }));
    };

    deliver({ source: 'myapes-form-embed', type: 'height', height: 120 });
    assert.equal(iframe.style.height, '240px');

    deliver({ source: 'myapes-form-embed', type: 'height', height: 640 });
    assert.equal(iframe.style.height, '640px');

    deliver({ source: 'other-widget', type: 'height', height: 900 });
    assert.equal(iframe.style.height, '640px');

    deliver({ source: 'myapes-ticket-embed', type: 'height', height: 800 }, { other: true });
    assert.equal(iframe.style.height, '640px');

    deliver({ source: 'myapes-form-embed', type: 'submitted', reference: '#12' });
    assert.deepEqual(
        page.nodes[0].events.map((event) => event.type),
        ['myapes-form-submitted', 'myapes-ticket-submitted'],
    );
    assert.equal(page.nodes[0].events[0].detail.reference, '#12');
});

test('a failed token request tells the visitor the form could not be loaded', async () => {
    const page = await runLoader(formsLoader, {
        scriptSrc: 'https://myaccount.example/embed/forms/loader.js',
        mounts: [{
            'data-myapes-form-embed': '',
            'data-public-key': 'tef_example',
        }],
        fetchImpl: () => Promise.resolve({ ok: false }),
    });

    assert.equal(page.nodes[0].textContent, 'This form could not be loaded.');
});

test('an already mounted placeholder and a placeholder without a key are left alone', async () => {
    const page = await runLoader(formsLoader, {
        scriptSrc: 'https://myaccount.example/embed/forms/loader.js',
        mounts: [
            {
                'data-myapes-form-embed': '',
                'data-public-key': 'tef_example',
                'data-mounted': '1',
            },
            { 'data-myapes-form-embed': '' },
        ],
        fetchImpl: okFetch,
    });

    assert.equal(page.fetchCalls.length, 0);
    assert.equal(page.iframes().length, 0);
});

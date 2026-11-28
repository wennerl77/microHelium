import './vue-loader.js';
import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html><body><div id="app"></div></body></html>', {
    url: 'http://localhost/',
});
globalThis.window = dom.window;
globalThis.document = dom.window.document;
globalThis.HTMLElement = dom.window.HTMLElement;
globalThis.SVGElement = dom.window.SVGElement;
globalThis.Element = dom.window.Element;
globalThis.Node = dom.window.Node;
globalThis.localStorage = dom.window.localStorage;

const { createApp, nextTick } = await import('vue');

const {
    default: SidebarContestClock,
    readStoredContestId,
    writeStoredContestId,
    resolveSelectedContest,
} = await import('../../resources/js/components/SidebarContestClock.vue');

function makeContest(overrides = {}) {
    const now = Date.now();
    return {
        id: 1,
        name: 'Maratona Principal',
        start_time: new Date(now - 10 * 60000).toISOString(),
        duration: 120,
        end_time: new Date(now + 110 * 60000).toISOString(),
        server_time: new Date(now).toISOString(),
        freeze_time: 60,
        is_running: true,
        is_frozen: false,
        is_ended: false,
        is_unfrozen: false,
        unfrozen_at: null,
        is_finalized: false,
        finalized_at: null,
        ...overrides,
    };
}

async function mountWithClocks(clocks) {
    globalThis.fetch = async () => ({
        ok: true,
        json: async () => clocks,
    });
    const host = document.createElement('div');
    document.getElementById('app').appendChild(host);
    const app = createApp(SidebarContestClock);
    const vm = app.mount(host);
    await new Promise((resolve) => setTimeout(resolve, 10));
    await nextTick();
    return {
        host,
        vm,
        unmount() {
            app.unmount();
            host.remove();
        },
    };
}

test('resolveSelectedContest falls back to first when stored id is missing', () => {
    const list = [makeContest({ id: 10, name: 'A' }), makeContest({ id: 20, name: 'B' })];
    assert.equal(resolveSelectedContest(list, 999).id, 10);
    assert.equal(resolveSelectedContest(list, 20).id, 20);
    assert.equal(resolveSelectedContest([], 20), null);
});

test('storage helpers handle throwing storage gracefully', () => {
    const broken = {
        getItem() { throw new Error('denied'); },
        setItem() { throw new Error('quota'); },
    };
    assert.equal(readStoredContestId(broken), null);
    assert.doesNotThrow(() => writeStoredContestId(5, broken));
});

test('with a single contest, hides contest name and switcher list', async () => {
    localStorage.clear();
    const { host, unmount } = await mountWithClocks([makeContest({ id: 1, name: 'Única' })]);
    try {
        assert.equal(host.querySelector('.sidebar-contest-name'), null);
        assert.equal(host.querySelector('.sidebar-contest-toggle'), null);
        assert.equal(host.querySelector('.sidebar-contest-list'), null);
        assert.equal(host.querySelectorAll('[role="timer"]').length, 1);
    } finally {
        unmount();
    }
});

test('with multiple contests, allows switching, persists selection and closes on Escape', async () => {
    localStorage.clear();
    const now = Date.now();
    const clocks = [
        makeContest({ id: 1, name: 'Prova Alpha' }),
        makeContest({
            id: 2,
            name: 'Prova Beta',
            start_time: new Date(now + 30 * 60000).toISOString(),
            end_time: new Date(now + 150 * 60000).toISOString(),
            is_running: false,
        }),
    ];
    const { host, unmount } = await mountWithClocks(clocks);
    try {
        assert.equal(host.querySelector('.sidebar-contest-name').textContent, 'Prova Alpha');
        const toggle = host.querySelector('.sidebar-contest-toggle');
        assert.ok(toggle);
        assert.equal(toggle.getAttribute('aria-expanded'), 'false');
        assert.match(toggle.textContent, /2 competições/);
        assert.equal(host.querySelector('.sidebar-contest-list'), null);

        toggle.click();
        await nextTick();
        assert.equal(toggle.getAttribute('aria-expanded'), 'true');

        const items = host.querySelectorAll('.sidebar-contest-item');
        assert.equal(items.length, 2);
        assert.equal(host.querySelectorAll('[role="timer"]').length, 1);
        assert.equal(items[1].querySelector('.sidebar-contest-item-time').getAttribute('aria-hidden'), 'true');
        assert.match(items[1].querySelector('.sidebar-contest-item-state').textContent, /Começa em/);

        items[1].click();
        await nextTick();
        assert.equal(host.querySelector('.sidebar-contest-name').textContent, 'Prova Beta');
        assert.equal(localStorage.getItem('microhelium.sidebar_contest_id'), '2');
        assert.equal(host.querySelector('.sidebar-contest-list'), null);

        // Reabre e fecha com Escape
        toggle.click();
        await nextTick();
        assert.ok(host.querySelector('.sidebar-contest-list'));
        document.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'Escape' }));
        await nextTick();
        assert.equal(host.querySelector('.sidebar-contest-list'), null);
    } finally {
        unmount();
    }
});

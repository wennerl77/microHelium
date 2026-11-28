import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

import {
    SIDEBAR_SCROLL_KEY,
    saveSidebarScroll,
    restoreSidebarScroll,
    initializeSidebarScroll,
} from '../../resources/js/ui/sidebar-scroll.js';

function createMemoryStorage(initial = {}) {
    const map = new Map(Object.entries(initial));
    return {
        getItem(key) {
            return map.has(key) ? map.get(key) : null;
        },
        setItem(key, value) {
            map.set(key, String(value));
        },
    };
}

test('salva e restaura o scrollTop da sidebar', () => {
    const storage = createMemoryStorage();
    const el = { scrollTop: 342 };

    assert.equal(saveSidebarScroll(el, storage), true);
    assert.equal(storage.getItem(SIDEBAR_SCROLL_KEY), '342');

    const target = { scrollTop: 0 };
    assert.equal(restoreSidebarScroll(target, storage), true);
    assert.equal(target.scrollTop, 342);
});

test('arredonda valores fracionários ao salvar', () => {
    const storage = createMemoryStorage();
    const el = { scrollTop: 127.6 };

    assert.equal(saveSidebarScroll(el, storage), true);
    assert.equal(storage.getItem(SIDEBAR_SCROLL_KEY), '128');
});

test('não lança erro quando o storage falha em getItem ou setItem', () => {
    const throwingStorage = {
        getItem() {
            throw new Error('QuotaExceededError / SecurityError');
        },
        setItem() {
            throw new Error('QuotaExceededError / SecurityError');
        },
    };
    const el = { scrollTop: 150 };

    assert.equal(saveSidebarScroll(el, throwingStorage), false);

    const target = { scrollTop: 25 };
    assert.equal(restoreSidebarScroll(target, throwingStorage), false);
    assert.equal(target.scrollTop, 25);
});

test('ignora ausência de valor ou valores inválidos no storage', () => {
    const target = { scrollTop: 10 };

    assert.equal(restoreSidebarScroll(target, createMemoryStorage()), false);
    assert.equal(target.scrollTop, 10);

    for (const invalid of ['', '   ', 'abc', '-15', 'NaN', 'Infinity']) {
        const storage = createMemoryStorage({ [SIDEBAR_SCROLL_KEY]: invalid });
        assert.equal(restoreSidebarScroll(target, storage), false);
        assert.equal(target.scrollTop, 10);
    }
});

test('retorna false quando o elemento ou storage é nulo', () => {
    const storage = createMemoryStorage({ [SIDEBAR_SCROLL_KEY]: '100' });

    assert.equal(saveSidebarScroll(null, storage), false);
    assert.equal(saveSidebarScroll({ scrollTop: 50 }, null), false);
    assert.equal(restoreSidebarScroll(null, storage), false);
    assert.equal(restoreSidebarScroll({ scrollTop: 0 }, null), false);
});

test('initializeSidebarScroll persiste no pagehide e no scroll com rAF e sai limpo sem nav', () => {
    const noop = initializeSidebarScroll(null, null, null);
    assert.equal(typeof noop, 'function');
    assert.doesNotThrow(() => noop());

    const dom = new JSDOM('<!doctype html><html><body><nav id="sidebar-nav"></nav></body></html>');
    const nav = dom.window.document.getElementById('sidebar-nav');
    const storage = createMemoryStorage();

    let queuedCallback = null;
    dom.window.requestAnimationFrame = (cb) => {
        queuedCallback = cb;
        return 1;
    };
    dom.window.cancelAnimationFrame = () => {
        queuedCallback = null;
    };

    const cleanup = initializeSidebarScroll(nav, storage, dom.window);

    nav.scrollTop = 210;
    nav.dispatchEvent(new dom.window.Event('scroll'));
    assert.equal(storage.getItem(SIDEBAR_SCROLL_KEY), null);

    queuedCallback();
    assert.equal(storage.getItem(SIDEBAR_SCROLL_KEY), '210');

    nav.scrollTop = 480;
    dom.window.dispatchEvent(new dom.window.Event('pagehide'));
    assert.equal(storage.getItem(SIDEBAR_SCROLL_KEY), '480');

    cleanup();
});

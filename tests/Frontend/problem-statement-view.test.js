import './vue-loader.js';
import test, { afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html><head></head><body><main id="app"></main></body></html>', {
    url: 'https://microhelium.test/practice/problems/1',
});

for (const key of ['window', 'document', 'Element', 'HTMLElement', 'Document', 'SVGElement', 'Node', 'Event', 'MutationObserver']) {
    globalThis[key] = dom.window[key];
}

class FakeCSSStyleSheet {
    constructor() {
        this.cssText = '';
    }
    replaceSync(text) {
        this.cssText = String(text);
    }
}

globalThis.CSSStyleSheet = FakeCSSStyleSheet;
document.adoptedStyleSheets = [];

const { createApp, nextTick } = await import('vue');
const ProblemStatementView = (await import('../../resources/js/components/ProblemStatementView.vue')).default;

let app;
afterEach(() => {
    app?.unmount();
    app = null;
    document.body.innerHTML = '<main id="app"></main>';
    document.adoptedStyleSheets = [];
});

test('ProblemStatementView renders HTML inside .problem-statement-html and attaches scoped CSS via adoptedStyleSheets', async () => {
    app = createApp(ProblemStatementView, {
        html: '<p>Calcule <strong>A + B</strong>.</p>',
        css: '.problem-statement-html p { color: #056e96; }',
    });
    app.mount('#app');
    await nextTick();

    const container = document.querySelector('.problem-statement-html');
    assert.ok(container, 'expected .problem-statement-html container');
    assert.equal(container.querySelector('strong')?.textContent, 'A + B');
    assert.equal(document.querySelectorAll('style').length, 0, 'must not inject inline <style> elements (CSP)');
    assert.equal(document.adoptedStyleSheets.length, 1);
    assert.match(document.adoptedStyleSheets[0].cssText, /\.problem-statement-html p/);

    app.unmount();
    app = null;
    assert.equal(document.adoptedStyleSheets.length, 0, 'must detach stylesheet on unmount');
});

test('ProblemStatementView falls back to plain text when html is empty', async () => {
    app = createApp(ProblemStatementView, {
        html: '',
        css: '',
        fallback: 'Texto simples <não interpretado>',
    });
    app.mount('#app');
    await nextTick();

    const container = document.querySelector('.problem-statement-html');
    assert.ok(container);
    assert.equal(container.textContent, 'Texto simples <não interpretado>');
    assert.equal(document.adoptedStyleSheets.length, 0);
});

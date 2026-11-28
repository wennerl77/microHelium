import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { JSDOM } from 'jsdom';
import { initializeScoreboard } from '../../resources/js/ui/scoreboard.js';
import { initializeUI } from '../../resources/js/ui.js';

let dom;

function setupPage(html, { url = 'https://microhelium.test/scoreboard', matchesMobile = false, reducedMotion = false } = {}) {
    dom = new JSDOM(html, { url, pretendToBeVisual: true });
    for (const key of ['window', 'document', 'MutationObserver', 'CustomEvent', 'location', 'history', 'sessionStorage']) {
        globalThis[key] = dom.window[key];
    }

    const listeners = new Map();
    const createMql = query => {
        const isMobileQuery = query.includes('max-width: 699px');
        const isReducedMotion = query.includes('prefers-reduced-motion');
        const mql = {
            media: query,
            matches: isMobileQuery ? matchesMobile : (isReducedMotion ? reducedMotion : false),
            addEventListener(type, fn) {
                if (!listeners.has(query)) listeners.set(query, new Set());
                if (type === 'change') listeners.get(query).add(fn);
            },
            removeEventListener(type, fn) {
                if (type === 'change') listeners.get(query)?.delete(fn);
            },
        };
        return mql;
    };

    dom.window.matchMedia = createMql;
    globalThis.matchMedia = createMql;

    return {
        document: dom.window.document,
        window: dom.window,
        triggerMediaChange(query, matches) {
            for (const fn of listeners.get(query) ?? []) {
                fn({ matches, media: query });
            }
        },
    };
}

function buildScoreboardHtml({ currentUserId = '2', rowsCount = 12 } = {}) {
    const sampleTeams = [
        { id: 1, rank: 1, name: 'Águia Dourada', solved: 3, pending: 0 },
        { id: 2, rank: 2, name: 'Café Binário', solved: 2, pending: 1 },
        { id: 3, rank: 3, name: 'Dragão Veloz', solved: 0, pending: 1 },
    ];
    for (let i = 4; i <= rowsCount; i++) {
        sampleTeams.push({
            id: i,
            rank: i,
            name: `Time ${i}`,
            solved: i % 2 === 0 ? 1 : 0,
            pending: i === 11 ? 1 : 0,
        });
    }

    const rowsHtml = sampleTeams.map(team => `
        <tr data-sb-row
            data-user-id="${team.id}"
            data-rank="${team.rank}"
            data-solved="${team.solved}"
            data-pending="${team.pending}"
            data-team-search="${team.name}">
            <td>${team.rank}</td>
            <td>${team.name}</td>
        </tr>
    `).join('');

    const cardsHtml = sampleTeams.map(team => `
        <article data-sb-card
            data-user-id="${team.id}"
            data-rank="${team.rank}"
            data-solved="${team.solved}"
            data-pending="${team.pending}"
            data-team-search="${team.name}">
            <span>${team.name}</span>
        </article>
    `).join('');

    return `
    <div data-scoreboard-root data-current-user-id="${currentUserId}" data-density="comfortable" data-view="table">
        <div data-scoreboard-filter="scoreboard-table">
            <input id="sb-search" type="search" value="">
            <button type="button" data-filter-clear>Limpar</button>
            <button type="button" data-sb-chip="all" aria-pressed="true">Todos</button>
            <button type="button" data-sb-chip="top10" aria-pressed="false">Top 10</button>
            <button type="button" data-sb-chip="solved" aria-pressed="false">Com acertos</button>
            <button type="button" data-sb-chip="pending" aria-pressed="false">Pendentes</button>
            <span id="sb-filter-status" role="status" data-status-template=":visible de :total times"></span>
        </div>

        <button type="button" data-sb-density-btn="comfortable" aria-pressed="true">Confortável</button>
        <button type="button" data-sb-density-btn="compact" aria-pressed="false">Compacto</button>

        <button type="button" data-sb-view-btn="table" aria-pressed="true">Tabela</button>
        <button type="button" data-sb-view-btn="cards" aria-pressed="false">Cards</button>

        <button type="button" data-sb-jump-me>Meu time</button>

        <button type="button" id="sb-projector-toggle" data-sb-projector aria-pressed="false" data-label-on="Sair do telão" data-label-off="Modo telão">Modo telão</button>
        <button type="button" id="sb-projector-exit" data-sb-projector-exit hidden>Sair</button>

        <button type="button" data-sb-autorefresh="30" aria-pressed="false" data-label-on="Auto-atualizar (:seconds s)" data-label-off="Auto-atualizar">Auto-atualizar</button>

        <div data-sb-table-view>
            <div id="scoreboard-table-region" class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="scoreboard-heading">
                <h2 id="scoreboard-heading">Placar</h2>
                <table id="scoreboard-table">
                    <tbody>
                        ${rowsHtml}
                        <tr id="scoreboard-table-empty" hidden><td colspan="2">Vazio</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div data-sb-cards-view hidden>
            ${cardsHtml}
            <p id="scoreboard-cards-empty" hidden>Vazio</p>
        </div>
    </div>`;
}

afterEach(() => {
    dom?.window.close();
    dom = null;
});

test('accent-insensitive search + chips (top10, solved, pending), table+cards sync, status count, URL params, popstate and clear', () => {
    const { document, window } = setupPage(buildScoreboardHtml(), {
        url: 'https://microhelium.test/scoreboard?contest=7&ui-scoreboard-table=aguia#placar',
    });

    initializeScoreboard(document);

    const search = document.getElementById('sb-search');
    const status = document.getElementById('sb-filter-status');
    const rows = [...document.querySelectorAll('[data-sb-row]')];
    const cards = [...document.querySelectorAll('[data-sb-card]')];
    const tableEmpty = document.getElementById('scoreboard-table-empty');
    const cardsEmpty = document.getElementById('scoreboard-cards-empty');

    // Initial URL restore ("aguia" matches "Águia Dourada")
    assert.equal(search.value, 'aguia');
    assert.equal(status.textContent, '1 de 12 times');
    assert.equal(rows.filter(r => !r.hidden).length, 1);
    assert.equal(cards.filter(c => !c.hidden).length, 1);
    assert.equal(rows[0].hidden, false);
    assert.equal(cards[0].hidden, false);
    assert.equal(tableEmpty.hidden, true);
    assert.equal(cardsEmpty.hidden, true);

    // Clear resets search & chip, updates URL preserving unrelated params/hash, and restores focus
    document.querySelector('[data-filter-clear]').click();
    assert.equal(search.value, '');
    assert.equal(document.activeElement, search);
    assert.equal(status.textContent, '12 de 12 times');
    const afterClearUrl = new URL(window.location.href);
    assert.equal(afterClearUrl.searchParams.get('contest'), '7');
    assert.equal(afterClearUrl.searchParams.has('ui-scoreboard-table'), false);
    assert.equal(afterClearUrl.searchParams.has('ui-scoreboard-table-chip'), false);
    assert.equal(window.location.hash, '#placar');

    // Chip: top10
    document.querySelector('[data-sb-chip="top10"]').click();
    assert.equal(document.querySelector('[data-sb-chip="top10"]').getAttribute('aria-pressed'), 'true');
    assert.equal(document.querySelector('[data-sb-chip="all"]').getAttribute('aria-pressed'), 'false');
    assert.equal(rows.filter(r => !r.hidden).length, 10);
    assert.equal(cards.filter(c => !c.hidden).length, 10);
    assert.equal(status.textContent, '10 de 12 times');
    assert.equal(new URL(window.location.href).searchParams.get('ui-scoreboard-table-chip'), 'top10');

    // Chip: solved
    document.querySelector('[data-sb-chip="solved"]').click();
    const expectedSolved = 2 + 4; // teams 1,2 + even teams 4,6,8,10,12 => wait: 4,6,8,10,12 is 5 teams => 7 total
    assert.equal(expectedSolved + 1, 7);
    assert.equal(rows.filter(r => !r.hidden).length, 7);
    assert.equal(cards.filter(c => !c.hidden).length, 7);
    assert.equal(status.textContent, '7 de 12 times');

    // Chip: pending (teams 2, 3, 11)
    document.querySelector('[data-sb-chip="pending"]').click();
    assert.equal(rows.filter(r => !r.hidden).length, 3);
    assert.equal(cards.filter(c => !c.hidden).length, 3);

    // Search + chip combined with no matches reveals both empty states
    search.value = 'inexistente';
    search.dispatchEvent(new window.Event('input', { bubbles: true }));
    assert.equal(status.textContent, '0 de 12 times');
    assert.equal(tableEmpty.hidden, false);
    assert.equal(cardsEmpty.hidden, false);

    // popstate restores URL state
    window.history.replaceState(null, '', '?contest=7&ui-scoreboard-table=cafe&ui-scoreboard-table-chip=pending#placar');
    window.dispatchEvent(new window.Event('popstate'));
    assert.equal(search.value, 'cafe');
    assert.equal(document.querySelector('[data-sb-chip="pending"]').getAttribute('aria-pressed'), 'true');
    assert.equal(status.textContent, '1 de 12 times');
    assert.equal(rows[1].hidden, false);
    assert.equal(cards[1].hidden, false);
});

test('density toggles between comfortable and compact and persists in sessionStorage', () => {
    const { document, window } = setupPage(buildScoreboardHtml());
    window.sessionStorage.setItem('sb-density', 'compact');

    initializeScoreboard(document);

    const root = document.querySelector('[data-scoreboard-root]');
    const comfortableBtn = document.querySelector('[data-sb-density-btn="comfortable"]');
    const compactBtn = document.querySelector('[data-sb-density-btn="compact"]');

    assert.equal(root.dataset.density, 'compact');
    assert.equal(compactBtn.getAttribute('aria-pressed'), 'true');
    assert.equal(comfortableBtn.getAttribute('aria-pressed'), 'false');

    comfortableBtn.click();
    assert.equal(root.dataset.density, 'comfortable');
    assert.equal(comfortableBtn.getAttribute('aria-pressed'), 'true');
    assert.equal(compactBtn.getAttribute('aria-pressed'), 'false');
    assert.equal(window.sessionStorage.getItem('sb-density'), 'comfortable');
});

test('view toggle defaults to cards under 700px, follows media changes until manual override in sessionStorage', () => {
    const { document, window, triggerMediaChange } = setupPage(buildScoreboardHtml(), { matchesMobile: true });

    initializeScoreboard(document);

    const root = document.querySelector('[data-scoreboard-root]');
    const tableView = document.querySelector('[data-sb-table-view]');
    const cardsView = document.querySelector('[data-sb-cards-view]');
    const tableBtn = document.querySelector('[data-sb-view-btn="table"]');
    const cardsBtn = document.querySelector('[data-sb-view-btn="cards"]');

    assert.equal(root.dataset.view, 'cards');
    assert.equal(tableView.hidden, true);
    assert.equal(cardsView.hidden, false);
    assert.equal(cardsBtn.getAttribute('aria-pressed'), 'true');
    assert.equal(tableBtn.getAttribute('aria-pressed'), 'false');

    // Without manual override, viewport change switches back to table
    triggerMediaChange('(max-width: 699px)', false);
    assert.equal(root.dataset.view, 'table');
    assert.equal(tableView.hidden, false);
    assert.equal(cardsView.hidden, true);

    // Manual override saves to sessionStorage and ignores further media changes
    cardsBtn.click();
    assert.equal(window.sessionStorage.getItem('sb-view'), 'cards');
    assert.equal(root.dataset.view, 'cards');
    triggerMediaChange('(max-width: 699px)', false);
    assert.equal(root.dataset.view, 'cards');
});

test('jump to my team clears active filters, scrolls target into view and pulses row/card for 2s', t => {
    t.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const { document, window } = setupPage(buildScoreboardHtml({ currentUserId: '2' }), { reducedMotion: true });

    initializeScoreboard(document);

    const search = document.getElementById('sb-search');
    search.value = 'Dragao';
    search.dispatchEvent(new window.Event('input', { bubbles: true }));

    const myRow = document.querySelector('[data-sb-row][data-user-id="2"]');
    assert.equal(myRow.hidden, true);

    let scrollCalls = [];
    myRow.scrollIntoView = opts => scrollCalls.push(opts);

    document.querySelector('[data-sb-jump-me]').click();

    assert.equal(search.value, '');
    assert.equal(myRow.hidden, false);
    assert.deepEqual(scrollCalls, [{ behavior: 'auto', block: 'center' }]);
    assert.equal(myRow.classList.contains('sb-row--pulse'), true);

    t.mock.timers.tick(1999);
    assert.equal(myRow.classList.contains('sb-row--pulse'), true);
    t.mock.timers.tick(1);
    assert.equal(myRow.classList.contains('sb-row--pulse'), false);
});

test('projector mode toggles body class, labels, exit button and restores focus on Escape', () => {
    const { document, window } = setupPage(buildScoreboardHtml());
    initializeScoreboard(document);

    const toggle = document.getElementById('sb-projector-toggle');
    const exit = document.getElementById('sb-projector-exit');

    assert.equal(document.body.classList.contains('scoreboard-projector'), false);
    assert.equal(exit.hidden, true);
    assert.equal(toggle.textContent, 'Modo telão');

    toggle.click();
    assert.equal(document.body.classList.contains('scoreboard-projector'), true);
    assert.equal(toggle.getAttribute('aria-pressed'), 'true');
    assert.equal(toggle.textContent, 'Sair do telão');
    assert.equal(exit.hidden, false);
    assert.equal(window.sessionStorage.getItem('sb-projector'), '1');

    exit.focus();
    document.dispatchEvent(new window.KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }));

    assert.equal(document.body.classList.contains('scoreboard-projector'), false);
    assert.equal(toggle.getAttribute('aria-pressed'), 'false');
    assert.equal(toggle.textContent, 'Modo telão');
    assert.equal(exit.hidden, true);
    assert.equal(document.activeElement, toggle);
    assert.equal(window.sessionStorage.getItem('sb-projector'), '0');
});

test('auto-refresh 30s counts down, pauses while document.hidden is true and invokes onReload once at zero', t => {
    t.mock.timers.enable({ apis: ['setInterval', 'setTimeout'] });
    const { document, window } = setupPage(buildScoreboardHtml());

    let hidden = false;
    Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });

    let reloadCount = 0;
    initializeScoreboard(document, { onReload: () => { reloadCount++; } });

    const btn = document.querySelector('[data-sb-autorefresh]');
    assert.equal(btn.getAttribute('aria-pressed'), 'false');
    assert.equal(btn.textContent, 'Auto-atualizar');

    btn.click();
    assert.equal(btn.getAttribute('aria-pressed'), 'true');
    assert.equal(btn.textContent, 'Auto-atualizar (30 s)');
    assert.equal(window.sessionStorage.getItem('sb-autorefresh'), '1');

    t.mock.timers.tick(5000);
    assert.equal(btn.textContent, 'Auto-atualizar (25 s)');

    // Pause while document is hidden
    hidden = true;
    t.mock.timers.tick(10000);
    assert.equal(btn.textContent, 'Auto-atualizar (25 s)');

    // Resume and tick down to 0
    hidden = false;
    t.mock.timers.tick(24000);
    assert.equal(btn.textContent, 'Auto-atualizar (1 s)');
    assert.equal(reloadCount, 0);

    t.mock.timers.tick(1000);
    assert.equal(reloadCount, 1);

    // Further ticks do not re-trigger onReload
    t.mock.timers.tick(5000);
    assert.equal(reloadCount, 1);
});

test('horizontal scroll indicator toggles .is-scrolled-x and ui.js preserves existing ARIA attributes on scroll regions', () => {
    const { document, window } = setupPage(buildScoreboardHtml());
    initializeUI();

    const region = document.getElementById('scoreboard-table-region');
    assert.equal(region.getAttribute('aria-labelledby'), 'scoreboard-heading');
    assert.equal(region.hasAttribute('aria-label'), false);
    assert.equal(region.classList.contains('is-scrolled-x'), false);

    Object.defineProperty(region, 'scrollLeft', { configurable: true, value: 12 });
    region.dispatchEvent(new window.Event('scroll'));
    assert.equal(region.classList.contains('is-scrolled-x'), true);
});

test('static CSP and i18n check: scoreboard.js does not manipulate inline styles or hardcode UI literals', () => {
    const source = fs.readFileSync(path.resolve('resources/js/ui/scoreboard.js'), 'utf8');
    assert.equal(/\.style\b/.test(source), false, 'scoreboard.js must not access .style');
    assert.equal(/setAttribute\s*\(\s*['"`]style['"`]/i.test(source), false, 'scoreboard.js must not set style attribute');

    const stripped = source
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .replace(/(^|[^:'"])\/\/.*$/gm, '$1');
    const literals = [];
    for (const match of stripped.matchAll(/'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)"/gs)) {
        const lit = match[1] || match[2] || '';
        if (/[\u00C0-\u00D6\u00D8-\u00F6\u00F8-\u00FF]/.test(lit) || /^[A-Z][a-z]+(?:[\s,.!?:]|$)/.test(lit)) {
            literals.push(lit);
        }
    }
    assert.deepEqual(literals, [], 'scoreboard.js must not contain hardcoded interface literals');
});

test('jump to my team in cards view targets the visible card even when cards reuse data-sb-row', t => {
    t.mock.timers.enable({ apis: ['setTimeout', 'setInterval'] });
    const html = buildScoreboardHtml({ currentUserId: '2', rowsCount: 3 }).replace(/data-sb-card(?!s-)/g, 'data-sb-row');
    const { document } = setupPage(html, { matchesMobile: true });

    initializeScoreboard(document);

    const status = document.getElementById('sb-filter-status');
    assert.equal(status.textContent, '3 de 3 times');

    const cardsView = document.querySelector('[data-sb-cards-view]');
    const myCard = cardsView.querySelector('[data-user-id="2"]');
    let scrolled = false;
    myCard.scrollIntoView = () => { scrolled = true; };

    document.querySelector('[data-sb-jump-me]').click();
    assert.equal(scrolled, true);
    assert.equal(myCard.classList.contains('sb-row--pulse'), true);
});

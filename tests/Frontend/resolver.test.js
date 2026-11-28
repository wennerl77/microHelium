import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { initializeResolver, rankTeams, findNextCursor } from '../../resources/js/ui/resolver.js';

let dom;

function setupResolverDom(resolverData) {
    const html = `
        <!doctype html>
        <html>
        <body>
            <div id="scoreboard-root" data-resolver-root>
                <span data-resolver-pending-count>0</span>
                <p data-resolver-status></p>
                <button type="button" data-resolver-next>Próxima revelação</button>
                <button type="button" data-resolver-reset>Reiniciar</button>
                <button type="button" data-resolver-maximize aria-pressed="false" data-label-on="Restaurar placar" data-label-off="Maximizar placar">Maximizar placar</button>
                <button type="button" data-resolver-projector aria-pressed="false" data-label-on="Sair" data-label-off="Telão">Telão</button>
                <table id="resolver-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Time</th><th>Resolvidos</th><th>Tempo Total</th>
                            ${resolverData.problems.map(p => `<th>${p.short_name}</th>`).join('')}
                        </tr>
                    </thead>
                    <tbody id="resolver-tbody"></tbody>
                </table>
                <script type="application/json" id="resolver-initial-data">${JSON.stringify(resolverData)}</script>
            </div>
        </body>
        </html>
    `;

    dom = new JSDOM(html, { url: 'https://microhelium.test/scoreboard/resolver', pretendToBeVisual: true });
    for (const key of ['window', 'document']) {
        globalThis[key] = dom.window[key];
    }

    return dom.window;
}

afterEach(() => {
    dom?.window?.close();
    dom = null;
});

function samplePayload() {
    return {
        contest: { id: 1, name: 'Maratona', penalty: 20, is_frozen: true, is_running: false, is_finalized: false },
        problems: [
            { id: 10, short_name: 'A', name: 'Alpha', color: { hex: '#079BD0', stroke: '#07152A', name: 'Azul' } },
            { id: 20, short_name: 'B', name: 'Beta', color: { hex: '#FFD900', stroke: '#091B4A', name: 'Amarelo' } },
        ],
        teams: [
            {
                user_id: 1,
                name: 'Equipe Líder',
                site_name: 'Sede 1',
                rank: 1,
                problems_solved: 1,
                total_time: 50,
                penalty_time: 0,
                last_solved_time: 50,
                cells: {
                    '10': { problem_id: 10, attempts: 1, is_solved: true, is_first_solver: true, solved_time: 50, penalty_time: 0, pending: 0, first_solve_key: [3000, 1], pending_runs: [] },
                },
            },
            {
                user_id: 2,
                name: 'Equipe Subindo',
                site_name: 'Sede 1',
                rank: 2,
                problems_solved: 1,
                total_time: 100,
                penalty_time: 0,
                last_solved_time: 100,
                cells: {
                    '10': { problem_id: 10, attempts: 1, is_solved: true, is_first_solver: false, solved_time: 100, penalty_time: 0, pending: 0, first_solve_key: [6000, 2], pending_runs: [] },
                    '20': {
                        problem_id: 20,
                        attempts: 0,
                        is_solved: false,
                        is_first_solver: false,
                        solved_time: 0,
                        penalty_time: 0,
                        pending: 2,
                        first_solve_key: null,
                        pending_runs: [
                            { id: 11, is_accepted: false, counts_as_attempt: true, solved_time: 250, solved_seconds: 15000, verdict: 'NO' },
                            { id: 12, is_accepted: true, counts_as_attempt: true, solved_time: 260, solved_seconds: 15600, verdict: 'YES' },
                        ],
                    },
                },
            },
            {
                user_id: 3,
                name: 'Equipe Lanterna',
                site_name: 'Sede 2',
                rank: 3,
                problems_solved: 0,
                total_time: 0,
                penalty_time: 0,
                last_solved_time: 0,
                cells: {
                    '10': {
                        problem_id: 10,
                        attempts: 0,
                        is_solved: false,
                        is_first_solver: false,
                        solved_time: 0,
                        penalty_time: 0,
                        pending: 1,
                        first_solve_key: null,
                        pending_runs: [
                            { id: 10, is_accepted: false, counts_as_attempt: true, solved_time: 245, solved_seconds: 14700, verdict: 'NO' },
                        ],
                    },
                },
            },
        ],
    };
}

test('rankTeams sorts by ICPC criteria including last_solved_time', () => {
    const teams = [
        { user_id: 1, problems_solved: 1, total_time: 100, last_solved_time: 100 },
        { user_id: 2, problems_solved: 1, total_time: 100, last_solved_time: 80 },
        { user_id: 3, problems_solved: 2, total_time: 250, last_solved_time: 200 },
    ];
    rankTeams(teams);
    assert.deepEqual(teams.map(t => t.user_id), [3, 2, 1]);
    assert.deepEqual(teams.map(t => t.rank), [1, 2, 3]);
});

test('resolver reveals bottom-up, decrements pending, reorders on AC, and resets cleanly', () => {
    const win = setupResolverDom(samplePayload());
    const doc = win.document;

    initializeResolver(doc, { revealDelayMs: 0 });

    const tbody = doc.getElementById('resolver-tbody');
    const nextBtn = doc.querySelector('[data-resolver-next]');
    const resetBtn = doc.querySelector('[data-resolver-reset]');
    const pendingCounter = doc.querySelector('[data-resolver-pending-count]');

    // Inicia selecionando a última equipe com pendência (Equipe Lanterna, user_id=3)
    assert.equal(pendingCounter.textContent, '3');
    assert.equal(tbody.querySelector('tr.sb-resolver-active-row')?.dataset.userId, '3');

    // Clique 1: revela WA único da Equipe Lanterna -> vira -1 e cursor sobe para Equipe Subindo (user_id=2)
    nextBtn.click();
    assert.equal(pendingCounter.textContent, '2');
    const lanternaCell = tbody.querySelector('tr[data-user-id="3"] td[data-problem-id="10"]');
    assert.ok(lanternaCell.innerHTML.includes('sb-cell--wa'));
    assert.equal(tbody.querySelector('tr.sb-resolver-active-row')?.dataset.userId, '2');

    // Clique 2 (via teclado ArrowRight): consome WA da Equipe Subindo -> decrementa ?2 para ?1
    doc.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
    assert.equal(pendingCounter.textContent, '1');
    const subindoCell = tbody.querySelector('tr[data-user-id="2"] td[data-problem-id="20"]');
    assert.ok(subindoCell.textContent.includes('?1'));

    // Clique 3: consome AC da Equipe Subindo -> Equipe Subindo vai para #1 (2 resolvidos)
    nextBtn.click();
    assert.equal(pendingCounter.textContent, '0');
    assert.equal(nextBtn.disabled, true);
    const orderedIds = [...tbody.querySelectorAll('tr')].map(tr => tr.dataset.userId);
    assert.deepEqual(orderedIds, ['2', '1', '3']);
    assert.equal(tbody.querySelector('tr[data-user-id="2"] .sb-rank-pill').textContent, '1');
    assert.equal(tbody.querySelector('tr[data-user-id="2"] .sb-cell-time-total span').textContent, '380');
    assert.equal(tbody.querySelector('tr[data-user-id="2"] .sb-cell-penalty'), null);
    assert.ok(tbody.querySelector('tr[data-user-id="2"] td[data-problem-id="20"] .sb-cell--fts'));

    // Reiniciar simulação restaura ordem e contadores iniciais
    resetBtn.click();
    assert.equal(pendingCounter.textContent, '3');
    assert.equal(nextBtn.disabled, false);
    assert.deepEqual([...tbody.querySelectorAll('tr')].map(tr => tr.dataset.userId), ['1', '2', '3']);
    assert.equal(tbody.querySelector('tr.sb-resolver-active-row')?.dataset.userId, '3');
});

test('resolver blinks active cell before revealing result and ignores duplicate triggers while blinking', async () => {
    const win = setupResolverDom(samplePayload());
    const doc = win.document;

    initializeResolver(doc, { revealDelayMs: 40 });

    const tbody = doc.getElementById('resolver-tbody');
    const nextBtn = doc.querySelector('[data-resolver-next]');
    const pendingCounter = doc.querySelector('[data-resolver-pending-count]');
    const activeCell = tbody.querySelector('tr[data-user-id="3"] td[data-problem-id="10"]');

    doc.dispatchEvent(new win.KeyboardEvent('keydown', { key: ' ', bubbles: true }));
    assert.equal(activeCell.classList.contains('sb-resolver-blinking-cell'), true);
    assert.equal(nextBtn.getAttribute('aria-busy'), 'true');
    assert.equal(pendingCounter.textContent, '3');

    // Segundo disparo durante a piscada deve ser ignorado
    nextBtn.click();
    assert.equal(pendingCounter.textContent, '3');

    await new Promise(resolve => setTimeout(resolve, 60));

    assert.equal(pendingCounter.textContent, '2');
    assert.equal(nextBtn.hasAttribute('aria-busy'), false);
    assert.equal(activeCell.classList.contains('sb-resolver-blinking-cell'), false);
    assert.ok(activeCell.innerHTML.includes('sb-cell--wa'));
});

test('resolver maximizes and restores scoreboard via button and Escape key', () => {
    const win = setupResolverDom(samplePayload());
    const doc = win.document;

    initializeResolver(doc, { revealDelayMs: 0 });

    const maxBtn = doc.querySelector('[data-resolver-maximize]');
    assert.equal(doc.body.classList.contains('sb-resolver-maximized'), false);
    assert.equal(maxBtn.getAttribute('aria-pressed'), 'false');

    maxBtn.click();
    assert.equal(doc.body.classList.contains('sb-resolver-maximized'), true);
    assert.equal(maxBtn.getAttribute('aria-pressed'), 'true');
    assert.equal(maxBtn.textContent, 'Restaurar placar');
    assert.notEqual(doc.activeElement, maxBtn);

    doc.dispatchEvent(new win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    assert.equal(doc.body.classList.contains('sb-resolver-maximized'), false);
    assert.equal(maxBtn.getAttribute('aria-pressed'), 'false');
    assert.equal(maxBtn.textContent, 'Maximizar placar');
});

import './vue-loader.js';
import test, { afterEach } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM(
    '<!doctype html><html><head><meta name="csrf-token" content="test-csrf"></head><body><span data-staff-tasks-badge class="hidden"></span><main id="app"></main></body></html>',
    { url: 'https://microhelium.test/' }
);
for (const key of ['window', 'document', 'location', 'history', 'Element', 'HTMLElement', 'Document', 'SVGElement', 'Node', 'Event', 'MutationObserver', 'localStorage']) {
    globalThis[key] = dom.window[key];
}

const { createApp, nextTick } = await import('vue');
const LabMap = (await import('../../resources/js/features/LabMap.vue')).default;
const StaffBalloonNotifier = (await import('../../resources/js/components/StaffBalloonNotifier.vue')).default;

const tick = async () => {
    await new Promise(resolve => setTimeout(resolve, 0));
    await nextTick();
};

const envelope = (data, status = 200) =>
    new Response(JSON.stringify({ data }), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });

let app;
afterEach(() => {
    app?.unmount();
    app = null;
    document.body.innerHTML = '<span data-staff-tasks-badge class="hidden"></span><main id="app"></main>';
});

test('LabMap renders 3 labs, filters by student name, and prevents duplicate staff selection', async () => {
    globalThis.fetch = async () =>
        envelope({
            contests: [{ id: 1, name: 'Maratona OB', is_active: true }],
            contest_id: 1,
            sites: [{ id: 10, name: 'IFMG - Ouro Branco' }],
            site_id: 10,
            labs: [
                {
                    id: 101,
                    site_id: 10,
                    lab_number: 1,
                    name: 'Lab 1',
                    pc_count: 4,
                    grid_columns: 2,
                    staff_id: 501,
                    staff: { user_id: 501, fullname: 'Staff Lab 1', username: 'staff_lab1' },
                    assignments: [
                        {
                            assignment_id: 1,
                            lab_id: 101,
                            user_id: 901,
                            fullname: 'Equipe Alpha',
                            username: 'team-alpha',
                            pc_number: 2,
                            school_name: 'IFMG',
                            members: [{ name: 'Maria Clara', academic_registry: '2026001' }],
                        },
                    ],
                },
                {
                    id: 102,
                    site_id: 10,
                    lab_number: 2,
                    name: 'Lab 2',
                    pc_count: 4,
                    grid_columns: 2,
                    staff_id: 502,
                    staff: { user_id: 502, fullname: 'Staff Lab 2', username: 'staff_lab2' },
                    assignments: [],
                },
                {
                    id: 103,
                    site_id: 10,
                    lab_number: 3,
                    name: 'Lab 3',
                    pc_count: 4,
                    grid_columns: 2,
                    staff_id: null,
                    staff: null,
                    assignments: [],
                },
            ],
            unassigned_teams: [
                {
                    user_id: 902,
                    fullname: 'Equipe Beta',
                    username: 'team-beta',
                    school_name: 'IFMG',
                    members: [{ name: 'Joao Pedro', academic_registry: '2026002' }],
                },
            ],
            staff_users: [
                { user_id: 501, fullname: 'Staff Lab 1', username: 'staff_lab1', assigned_lab_id: 101, assigned_lab_number: 1 },
                { user_id: 502, fullname: 'Staff Lab 2', username: 'staff_lab2', assigned_lab_id: 102, assigned_lab_number: 2 },
                { user_id: 503, fullname: 'Staff Lab 3', username: 'staff_lab3', assigned_lab_id: null, assigned_lab_number: null },
            ],
        });

    app = createApp(LabMap);
    app.mount('#app');
    await tick();

    const text = document.body.textContent;
    assert.match(text, /Lab 1/);
    assert.match(text, /Lab 2/);
    assert.match(text, /Lab 3/);
    assert.match(text, /Equipe Alpha/);
    assert.match(text, /Equipe Beta/);
    assert.match(text, /Maria Clara/);

    // Staff já alocado no Lab 1 aparece desabilitado no seletor do Lab 2
    const lab2StaffSelect = document.getElementById('lab-staff-102');
    const option501 = [...lab2StaffSelect.options].find(o => o.value === '501');
    assert.equal(option501.disabled, true);

    const pdfLink = document.querySelector('a[href="/backend/lab-map/export-pdf?site_id=10"]');
    assert.ok(pdfLink, 'Exportar PDF link should be rendered for current site');
});

test('StaffBalloonNotifier shows pending count badge and renders balloon details', async () => {
    globalThis.fetch = async () =>
        envelope({
            is_admin: false,
            has_assigned_lab: true,
            lab: { id: 101, lab_number: 1, name: 'Lab 1', site_id: 10, site_name: 'IFMG - Ouro Branco' },
            pending_count: 1,
            latest_task_id: 44,
            tasks: [
                {
                    id: 44,
                    task_number: 1,
                    contest_id: 1,
                    contest_name: 'Maratona OB',
                    lab_id: 101,
                    lab_number: 1,
                    lab_name: 'Lab 1',
                    pc_number: 7,
                    is_balloon: true,
                    description: 'Balao do problema A - Soma',
                    color_name: 'Vermelho',
                    color_hex: '#EF4444',
                    team_id: 901,
                    team_name: 'Equipe Alpha',
                    team_username: 'team-alpha',
                    members: ['Maria Clara'],
                },
            ],
        });

    app = createApp(StaffBalloonNotifier);
    app.mount('#app');
    await tick();

    assert.match(document.body.textContent, /Lab 1/);
    assert.equal(document.querySelector('[data-staff-tasks-badge]').textContent, '1');

    // Abre dropdown de pendências
    document.querySelector('button[aria-label*="Notificações"]').click();
    await tick();

    assert.match(document.body.textContent, /Lab 1 · PC 07/);
    assert.match(document.body.textContent, /Equipe Alpha/);
    assert.match(document.body.textContent, /Vermelho/);
});

test('StaffBalloonNotifier teleports new balloon toast directly to body outside header', async () => {
    const origSetInterval = globalThis.setInterval;
    const origClearInterval = globalThis.clearInterval;
    let capturedPoll = null;
    globalThis.setInterval = (fn) => {
        capturedPoll = fn;
        return 1;
    };
    globalThis.clearInterval = () => {};

    let call = 0;
    globalThis.fetch = async () => {
        call++;
        if (call === 1) {
            return envelope({
                is_admin: false,
                has_assigned_lab: true,
                lab: { id: 101, lab_number: 1, name: 'Lab 1', site_id: 10, site_name: 'IFMG - Ouro Branco' },
                pending_count: 0,
                latest_task_id: 0,
                tasks: [],
            });
        }
        return envelope({
            is_admin: false,
            has_assigned_lab: true,
            lab: { id: 101, lab_number: 1, name: 'Lab 1', site_id: 10, site_name: 'IFMG - Ouro Branco' },
            pending_count: 1,
            latest_task_id: 99,
            tasks: [
                {
                    id: 99,
                    task_number: 2,
                    contest_id: 1,
                    contest_name: 'Maratona OB',
                    lab_id: 101,
                    lab_number: 1,
                    lab_name: 'Lab 1',
                    pc_number: 11,
                    is_balloon: true,
                    description: 'Balao do problema B - Fatorial',
                    color_name: 'Azul',
                    color_hex: '#3B82F6',
                    team_id: 901,
                    team_name: 'Equipe Alpha',
                    team_username: 'team-alpha',
                    members: ['Maria Clara'],
                },
            ],
        });
    };

    try {
        document.body.innerHTML = '<span data-staff-tasks-badge class="hidden"></span><header id="site-header"><div id="app"></div></header>';
        app = createApp(StaffBalloonNotifier);
        app.mount('#app');
        await tick();

        assert.equal(document.querySelector('[data-staff-toast-stack]'), null);
        await capturedPoll();
        await tick();

        const stack = document.querySelector('[data-staff-toast-stack]');
        assert.ok(stack, 'Toast stack should be rendered');
        assert.equal(stack.parentElement, document.body);
        assert.equal(document.getElementById('site-header').contains(stack), false);
        assert.match(stack.textContent, /Lab 1 · PC 11/);
    } finally {
        globalThis.setInterval = origSetInterval;
        globalThis.clearInterval = origClearInterval;
    }
});

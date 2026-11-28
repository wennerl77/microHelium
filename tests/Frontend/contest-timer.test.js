import './vue-loader.js';
import test from 'node:test';
import assert from 'node:assert/strict';
const { default: Timer } = await import('../../resources/js/components/ContestTimer.vue');

function state(data, now) {
    const context = { contestData: data, now, freezeTime: 60 };
    for (const [key, compute] of Object.entries(Timer.computed)) Object.defineProperty(context, key, { get: () => compute.call(context) });
    return context;
}

test('server release overrides local freeze arithmetic, including after the contest ends', () => {
    const data = { start_time: '2026-09-15T12:00:00Z', duration: 60, is_running: false, is_frozen: true };
    const timer = state(data, Date.parse('2026-09-15T13:30:00Z'));
    assert.equal(timer.ended, true); assert.equal(timer.frozen, true); assert.equal(timer.formattedTime, '00:00:00');
    data.is_frozen = false; assert.equal(timer.frozen, false);
});
test('explicit server finalization and stopped state override the local remaining time', () => {
    const data = { start_time: '2026-09-15T12:00:00Z', duration: 60, is_running: false, is_finalized: true };
    const timer = state(data, Date.parse('2026-09-15T12:30:00Z'));
    assert.equal(timer.statusLabel, 'Competição finalizada'); assert.equal(timer.formattedTime, '00:00:00');
});

test('effective end from the server includes global time adjustments', () => {
    const data = { start_time: '2026-09-15T12:00:00Z', end_time: '2026-09-15T13:30:00Z', duration: 60, is_running: true, is_frozen: false };
    const timer = state(data, Date.parse('2026-09-15T13:10:00Z'));
    assert.equal(timer.ended, false); assert.equal(timer.formattedTime, '00:20:00');
});
test('a pre-start snapshot does not label the next minute as ended', () => {
    const data = { start_time: '2026-09-15T12:00:00Z', server_time: '2026-09-15T11:59:50Z', duration: 60, is_running: false, is_frozen: false };
    const timer = state(data, Date.parse('2026-09-15T12:00:10Z'));
    assert.equal(timer.ended, false); assert.equal(timer.statusLabel, 'Tempo restante');
});

test('phase transitions trigger reload when reloadOnTransition is enabled', () => {
    let reloads = 0;
    const context = {
        reloadOnTransition: true,
        reloading: false,
        triggerReload() {
            if (this.reloading) return;
            this.reloading = true;
            reloads += 1;
        },
    };

    Timer.watch.phase.call(context, 'live', null);
    assert.equal(reloads, 0);

    Timer.watch.phase.call(context, 'live', 'upcoming');
    assert.equal(reloads, 1);

    Timer.watch.phase.call(context, 'ended', 'live');
    assert.equal(reloads, 1);

    context.reloadOnTransition = false;
    context.reloading = false;
    Timer.watch.phase.call(context, 'ended', 'live');
    assert.equal(reloads, 1);
});

test('phase computed reflects upcoming, live, and ended states', () => {
    const data = { start_time: '2026-09-15T12:00:00Z', server_time: '2026-09-15T11:59:50Z', duration: 60, is_running: false, is_frozen: false };
    assert.equal(state(data, Date.parse('2026-09-15T11:59:55Z')).phase, 'upcoming');
    assert.equal(state(data, Date.parse('2026-09-15T12:00:05Z')).phase, 'live');
    assert.equal(state(data, Date.parse('2026-09-15T13:00:05Z')).phase, 'ended');
});

test('reactive frozen calculation triggers when crossing freeze window on controlled payload', () => {
    const data = {
        start_time: '2026-09-15T12:00:00Z',
        end_time: '2026-09-15T12:30:00Z',
        duration: 30,
        freeze_time: 5,
        is_running: true,
        is_frozen: false,
        is_unfrozen: false,
    };

    assert.equal(state(data, Date.parse('2026-09-15T12:24:59Z')).frozen, false);
    assert.equal(state(data, Date.parse('2026-09-15T12:25:00Z')).frozen, true);

    data.is_unfrozen = true;
    assert.equal(state(data, Date.parse('2026-09-15T12:26:00Z')).frozen, false);
});

test('frozen transition triggers reload when reloadOnFreeze is enabled', () => {
    let reloads = 0;
    const context = {
        reloadOnFreeze: true,
        reloading: false,
        triggerReload() {
            if (this.reloading) return;
            this.reloading = true;
            reloads += 1;
        },
    };

    Timer.watch.frozen.call(context, false, false);
    assert.equal(reloads, 0);

    Timer.watch.frozen.call(context, true, false);
    assert.equal(reloads, 1);
});

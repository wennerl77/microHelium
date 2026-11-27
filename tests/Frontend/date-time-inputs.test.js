import assert from 'node:assert/strict';
import test from 'node:test';
import { JSDOM } from 'jsdom';
import {
    HOURS_24,
    MINUTES_60,
    isoDateToBr,
    joinIsoDateTime,
    maskBrDate,
    parseBrDateToIso,
    splitIsoDateTime,
} from '../../resources/js/lib/datetime.js';
import { initializeDateTimeInputs } from '../../resources/js/ui/date-time-inputs.js';

test('maskBrDate formats digits into dd/mm/yyyy', () => {
    assert.equal(maskBrDate('26112026'), '26/11/2026');
    assert.equal(maskBrDate('2611'), '26/11');
    assert.equal(maskBrDate('26a1b1c202699'), '26/11/2026');
});

test('parseBrDateToIso validates calendar dates and leap years', () => {
    assert.equal(parseBrDateToIso('26/11/2026'), '2026-11-26');
    assert.equal(parseBrDateToIso('29/02/2024'), '2024-02-29');
    assert.equal(parseBrDateToIso('29/02/2025'), null);
    assert.equal(parseBrDateToIso('31/04/2026'), null);
    assert.equal(parseBrDateToIso('15/13/2026'), null);
    assert.equal(parseBrDateToIso('26/11/20'), null);
});

test('isoDateToBr, splitIsoDateTime, and joinIsoDateTime round-trip cleanly', () => {
    assert.equal(isoDateToBr('2026-11-26'), '26/11/2026');
    assert.deepEqual(splitIsoDateTime('2026-11-26T00:05'), {
        dateIso: '2026-11-26',
        hour: '00',
        minute: '05',
    });
    assert.deepEqual(splitIsoDateTime('2026-11-26 23:59:00'), {
        dateIso: '2026-11-26',
        hour: '23',
        minute: '59',
    });
    assert.equal(joinIsoDateTime('2026-11-26', '23', '59'), '2026-11-26T23:59');
    assert.equal(joinIsoDateTime('2026-11-26', '24', '00'), '');
    assert.equal(HOURS_24[0], '00');
    assert.equal(HOURS_24[23], '23');
    assert.equal(HOURS_24.length, 24);
    assert.equal(MINUTES_60.length, 60);
});

test('initializeDateTimeInputs syncs date, time, and datetime widgets', () => {
    const dom = new JSDOM(`<!doctype html><html><body>
        <div data-br-date>
            <input type="hidden" name="start_date" value="2026-11-26" data-br-hidden>
            <input type="text" value="26/11/2026" data-br-date-display required>
        </div>
        <div data-br-time>
            <input type="hidden" name="start_time" value="" data-br-hidden>
            <select data-br-hour required>
                <option value="">HH</option>
                <option value="00">00</option>
                <option value="14">14</option>
                <option value="23">23</option>
            </select>
            <select data-br-minute required>
                <option value="">MM</option>
                <option value="00">00</option>
                <option value="30">30</option>
            </select>
        </div>
        <div data-br-datetime>
            <input type="hidden" id="contestStart" name="contest_start" value="" data-br-hidden>
            <input type="text" value="" data-br-date-display required>
            <select data-br-hour required>
                <option value="">HH</option>
                <option value="21">21</option>
            </select>
            <select data-br-minute required>
                <option value="">MM</option>
                <option value="00">00</option>
                <option value="45">45</option>
            </select>
        </div>
    </body></html>`);

    const { document, Event } = dom.window;
    initializeDateTimeInputs(document);

    // Date widget masks and validates
    const dateHidden = document.querySelector('[data-br-date] [data-br-hidden]');
    const dateDisplay = document.querySelector('[data-br-date] [data-br-date-display]');
    dateDisplay.value = '31022026';
    dateDisplay.dispatchEvent(new Event('input', { bubbles: true }));
    assert.equal(dateDisplay.value, '31/02/2026');
    assert.equal(dateHidden.value, '');
    assert.ok(dateDisplay.validationMessage.includes('dd/mm/aaaa'));

    dateDisplay.value = '01122026';
    dateDisplay.dispatchEvent(new Event('input', { bubbles: true }));
    assert.equal(dateDisplay.value, '01/12/2026');
    assert.equal(dateHidden.value, '2026-12-01');
    assert.equal(dateDisplay.validationMessage, '');

    // Time widget combines 24h selects
    const timeHidden = document.querySelector('[data-br-time] [data-br-hidden]');
    const hourSelect = document.querySelector('[data-br-time] [data-br-hour]');
    const minuteSelect = document.querySelector('[data-br-time] [data-br-minute]');
    hourSelect.value = '23';
    hourSelect.dispatchEvent(new Event('change', { bubbles: true }));
    minuteSelect.value = '30';
    minuteSelect.dispatchEvent(new Event('change', { bubbles: true }));
    assert.equal(timeHidden.value, '23:30');

    // Datetime widget syncs programmatically via sync-from-value
    const dtHidden = document.getElementById('contestStart');
    const dtDisplay = document.querySelector('[data-br-datetime] [data-br-date-display]');
    const dtHour = document.querySelector('[data-br-datetime] [data-br-hour]');
    const dtMinute = document.querySelector('[data-br-datetime] [data-br-minute]');
    dtHidden.value = '2026-11-26T21:00';
    dtHidden.dispatchEvent(new Event('sync-from-value'));
    assert.equal(dtDisplay.value, '26/11/2026');
    assert.equal(dtHour.value, '21');
    assert.equal(dtMinute.value, '00');
});

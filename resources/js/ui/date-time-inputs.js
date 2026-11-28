import {
    isoDateToBr,
    joinIsoDateTime,
    maskBrDate,
    parseBrDateToIso,
    splitIsoDateTime,
} from '../lib/datetime.js';

function dispatchChange(el) {
    const EventCtor = el.ownerDocument?.defaultView?.Event || Event;
    el.dispatchEvent(new EventCtor('change', { bubbles: true }));
}

function applyDateMask(input) {
    const start = input.selectionStart ?? input.value.length;
    const digitsBefore = input.value.slice(0, start).replace(/\D/g, '').length;
    const masked = maskBrDate(input.value);
    input.value = masked;

    let pos = 0;
    let seen = 0;
    while (pos < masked.length && seen < digitsBefore) {
        if (/\d/.test(masked[pos])) seen++;
        pos++;
    }
    input.setSelectionRange?.(pos, pos);
}

function validateDateDisplay(display) {
    const raw = display.value.trim();
    if (!raw) {
        display.setCustomValidity('');
        return '';
    }
    const iso = parseBrDateToIso(raw);
    if (!iso) {
        display.setCustomValidity('Informe uma data válida no formato dd/mm/aaaa.');
        return '';
    }
    display.setCustomValidity('');
    return iso;
}

function bindDateWidget(container) {
    const hidden = container.querySelector('[data-br-hidden]');
    const display = container.querySelector('[data-br-date-display]');
    if (!hidden || !display) return;

    const syncFromHidden = () => {
        display.value = isoDateToBr(hidden.value);
        validateDateDisplay(display);
    };

    const syncToHidden = (emitChange = true) => {
        const iso = validateDateDisplay(display);
        if (hidden.value !== iso) {
            hidden.value = iso;
            if (emitChange) dispatchChange(hidden);
        }
    };

    if (!display.value && hidden.value) {
        syncFromHidden();
    } else {
        syncToHidden(false);
    }

    display.addEventListener('input', () => {
        applyDateMask(display);
        syncToHidden(true);
    });
    display.addEventListener('blur', () => syncToHidden(true));
    hidden.addEventListener('sync-from-value', syncFromHidden);
}

function bindTimeWidget(container) {
    const hidden = container.querySelector('[data-br-hidden]');
    const hour = container.querySelector('[data-br-hour]');
    const minute = container.querySelector('[data-br-minute]');
    if (!hidden || !hour || !minute) return;

    const syncFromHidden = () => {
        const match = /^(\d{2}):(\d{2})/.exec(String(hidden.value ?? '').trim());
        hour.value = match ? match[1] : '';
        minute.value = match ? match[2] : '';
    };

    const syncToHidden = (emitChange = true) => {
        const next = hour.value !== '' && minute.value !== ''
            ? `${hour.value}:${minute.value}`
            : '';
        if (hidden.value !== next) {
            hidden.value = next;
            if (emitChange) dispatchChange(hidden);
        }
    };

    if (hidden.value && (!hour.value || !minute.value)) {
        syncFromHidden();
    } else {
        syncToHidden(false);
    }

    hour.addEventListener('change', () => syncToHidden(true));
    minute.addEventListener('change', () => syncToHidden(true));
    hidden.addEventListener('sync-from-value', syncFromHidden);
}

function bindDateTimeWidget(container) {
    const hidden = container.querySelector('[data-br-hidden]');
    const display = container.querySelector('[data-br-date-display]');
    const hour = container.querySelector('[data-br-hour]');
    const minute = container.querySelector('[data-br-minute]');
    if (!hidden || !display || !hour || !minute) return;

    const syncFromHidden = () => {
        const parts = splitIsoDateTime(hidden.value);
        display.value = isoDateToBr(parts.dateIso);
        hour.value = parts.hour;
        minute.value = parts.minute;
        validateDateDisplay(display);
    };

    const syncToHidden = (emitChange = true) => {
        const dateIso = validateDateDisplay(display);
        const next = joinIsoDateTime(dateIso, hour.value, minute.value);
        if (hidden.value !== next) {
            hidden.value = next;
            if (emitChange) dispatchChange(hidden);
        }
    };

    if (hidden.value && !display.value) {
        syncFromHidden();
    } else {
        syncToHidden(false);
    }

    display.addEventListener('input', () => {
        applyDateMask(display);
        syncToHidden(true);
    });
    display.addEventListener('blur', () => syncToHidden(true));
    hour.addEventListener('change', () => syncToHidden(true));
    minute.addEventListener('change', () => syncToHidden(true));
    hidden.addEventListener('sync-from-value', syncFromHidden);
}

export function initializeDateTimeInputs(root = document) {
    root.querySelectorAll('[data-br-date]').forEach(bindDateWidget);
    root.querySelectorAll('[data-br-time]').forEach(bindTimeWidget);
    root.querySelectorAll('[data-br-datetime]').forEach(bindDateTimeWidget);
}

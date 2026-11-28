/**
 * Pure helpers for Brazilian dd/mm/yyyy dates and 24-hour (00-23) times.
 * Shared between Blade progressive-enhancement widgets and Vue components.
 */

export function maskBrDate(raw) {
    const digits = String(raw ?? '').replace(/\D/g, '').slice(0, 8);
    if (digits.length <= 2) return digits;
    if (digits.length <= 4) return `${digits.slice(0, 2)}/${digits.slice(2)}`;
    return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
}

export function parseBrDateToIso(brDate) {
    const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(String(brDate ?? '').trim());
    if (!match) return null;

    const day = Number(match[1]);
    const month = Number(match[2]);
    const year = Number(match[3]);
    if (year < 1000 || month < 1 || month > 12 || day < 1 || day > 31) return null;

    const check = new Date(Date.UTC(year, month - 1, day));
    if (
        check.getUTCFullYear() !== year
        || check.getUTCMonth() !== month - 1
        || check.getUTCDate() !== day
    ) {
        return null;
    }

    return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

export function isoDateToBr(isoDate) {
    const raw = String(isoDate ?? '').trim();
    const isoMatch = /^(\d{4})-(\d{2})-(\d{2})/.exec(raw);
    if (isoMatch) {
        return `${isoMatch[3]}/${isoMatch[2]}/${isoMatch[1]}`;
    }
    if (parseBrDateToIso(raw)) {
        return raw;
    }
    return '';
}

export function splitIsoDateTime(isoDateTime) {
    const raw = String(isoDateTime ?? '').trim();
    const match = /^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})/.exec(raw);
    if (!match) {
        const dateOnly = /^(\d{4}-\d{2}-\d{2})$/.exec(raw);
        return {
            dateIso: dateOnly ? dateOnly[1] : '',
            hour: '',
            minute: '',
        };
    }

    const hourNum = Number(match[2]);
    const minuteNum = Number(match[3]);
    return {
        dateIso: match[1],
        hour: hourNum >= 0 && hourNum <= 23 ? String(hourNum).padStart(2, '0') : '',
        minute: minuteNum >= 0 && minuteNum <= 59 ? String(minuteNum).padStart(2, '0') : '',
    };
}

export function joinIsoDateTime(dateIso, hour, minute) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(dateIso ?? ''))) return '';
    if (!/^(?:[01]\d|2[0-3])$/.test(String(hour ?? ''))) return '';
    if (!/^[0-5]\d$/.test(String(minute ?? ''))) return '';
    return `${dateIso}T${hour}:${minute}`;
}

export const HOURS_24 = Array.from({ length: 24 }, (_, i) => String(i).padStart(2, '0'));
export const MINUTES_60 = Array.from({ length: 60 }, (_, i) => String(i).padStart(2, '0'));

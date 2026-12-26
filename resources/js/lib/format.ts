export type Emptyable = string | number | boolean | null | undefined;
export type DateInput = Date | string | number | null | undefined;

const DEFAULT_TIME_ZONE = 'Asia/Jakarta';
const DEFAULT_EMPTY = '—';

export function emptyText(value: Emptyable, fallback = DEFAULT_EMPTY): string {
    if (value === null || value === undefined) return fallback;
    if (typeof value === 'string') {
        const trimmed = value.trim();
        return trimmed === '' ? fallback : trimmed;
    }
    return String(value);
}

function parseDateInput(value: DateInput): Date | null {
    if (value === null || value === undefined || value === '') return null;
    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? null : value;
    }
    if (typeof value === 'string') {
        const trimmed = value.trim();
        if (!trimmed) return null;
        // Anchor date-only strings to Jakarta midnight so timezone conversion never shifts the day.
        const normalized = /^\d{4}-\d{2}-\d{2}$/.test(trimmed) ? `${trimmed}T00:00:00+07:00` : trimmed;
        const parsed = new Date(normalized);
        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }
    const parsed = new Date(value);
    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

export function formatDate(
    value: DateInput,
    options?: { timeZone?: string; fallback?: string; weekday?: 'short' | 'long' },
): string {
    const fallback = options?.fallback ?? DEFAULT_EMPTY;
    const date = parseDateInput(value);
    if (!date) return fallback;

    const parts: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: options?.timeZone || DEFAULT_TIME_ZONE,
    };
    if (options?.weekday) {
        parts.weekday = options.weekday;
    }
    return new Intl.DateTimeFormat('id-ID', parts).format(date);
}

export function formatTime(
    value: DateInput,
    options?: { timeZone?: string; fallback?: string; withSeconds?: boolean },
): string {
    const fallback = options?.fallback ?? DEFAULT_EMPTY;
    const date = parseDateInput(value);
    if (!date) return fallback;

    const formatted = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        ...(options?.withSeconds ? { second: '2-digit' } : {}),
        hour12: false,
        timeZone: options?.timeZone || DEFAULT_TIME_ZONE,
    }).format(date);

    return formatted.replace(/:/g, '.');
}

export function formatDateTime(
    value: DateInput,
    options?: { timeZone?: string; fallback?: string },
): string {
    const fallback = options?.fallback ?? DEFAULT_EMPTY;
    const date = parseDateInput(value);
    if (!date) return fallback;

    const datePart = formatDate(date, options);
    const timePart = formatTime(date, options);
    return `${datePart}, ${timePart}`;
}

export function formatNumber(
    value: number | string | null | undefined,
    options?: { fallback?: string; minimumFractionDigits?: number; maximumFractionDigits?: number },
): string {
    const fallback = options?.fallback ?? DEFAULT_EMPTY;
    if (value === null || value === undefined || value === '') return fallback;
    const num = typeof value === 'number' ? value : Number(value);
    if (!Number.isFinite(num)) return fallback;

    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: options?.minimumFractionDigits,
        maximumFractionDigits: options?.maximumFractionDigits ?? 2,
    }).format(num);
}

export function formatMoney(
    value: number | string | null | undefined,
    options?: { fallback?: string; currencyPrefix?: string },
): string {
    const fallback = options?.fallback ?? DEFAULT_EMPTY;
    if (value === null || value === undefined || value === '') return fallback;
    const num = typeof value === 'number' ? value : Number(value);
    if (!Number.isFinite(num)) return fallback;

    const prefix = options?.currencyPrefix ?? 'Rp';
    const absFormatted = new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 0,
    }).format(Math.round(Math.abs(num)));

    return num < 0 ? `-${prefix} ${absFormatted}` : `${prefix} ${absFormatted}`;
}

export function formatDateTimeInput(value: DateInput, timeZone = DEFAULT_TIME_ZONE): string {
    const date = parseDateInput(value);
    if (!date) return '';
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: timeZone || DEFAULT_TIME_ZONE,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(date)
            .map((part) => [part.type, part.value]),
    );
    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

/** Tanggal menurut jam perangkat untuk input type="date"; toISOString() memakai UTC dan bisa mundur sehari. */
export function toDateInputValue(date = new Date()): string {
    return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
}

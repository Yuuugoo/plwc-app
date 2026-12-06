/**
 * Date helpers that always use the church's timezone, so the server-rendered
 * (SSR) HTML and the browser show the same thing.
 */
export const CHURCH_TIMEZONE = 'Asia/Manila';
const LOCALE = 'en-US';

/** "2026-12-13" (a date without time) → "Sun, Dec 13" style text. */
export function formatDay(ymd, options = { weekday: 'short', month: 'short', day: 'numeric' }) {
    if (!ymd) return '';
    return new Intl.DateTimeFormat(LOCALE, { ...options, timeZone: 'UTC' }).format(new Date(`${ymd}T00:00:00Z`));
}

/** ISO timestamp → formatted in the church timezone. */
export function formatDateTime(iso, options = { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }) {
    if (!iso) return '';
    return new Intl.DateTimeFormat(LOCALE, { ...options, timeZone: CHURCH_TIMEZONE }).format(new Date(iso));
}

export const formatTime = (iso) => formatDateTime(iso, { hour: 'numeric', minute: '2-digit' });

/** Parts for a calendar-style badge: { month: 'DEC', day: '13', weekday: 'Sun' }. */
export function dateBadge(isoOrYmd) {
    const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(isoOrYmd);
    const date = new Date(dateOnly ? `${isoOrYmd}T00:00:00Z` : isoOrYmd);
    const tz = dateOnly ? 'UTC' : CHURCH_TIMEZONE;
    const part = (opts) => new Intl.DateTimeFormat(LOCALE, { ...opts, timeZone: tz }).format(date);
    return { month: part({ month: 'short' }).toUpperCase(), day: part({ day: 'numeric' }), weekday: part({ weekday: 'short' }) };
}

/** "Dec 13, 10:00 AM – 12:00 PM" or across days "Dec 13, 10:00 AM – Dec 14, 5:00 PM". */
export function formatRange(startIso, endIso) {
    if (!endIso) return formatDateTime(startIso, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    const sameDay = formatDateTime(startIso, { year: 'numeric', month: 'numeric', day: 'numeric' })
        === formatDateTime(endIso, { year: 'numeric', month: 'numeric', day: 'numeric' });
    const start = formatDateTime(startIso, { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    return `${start} – ${sameDay ? formatTime(endIso) : formatDateTime(endIso)}`;
}

/** Value for <input type="datetime-local"> in the church timezone. */
export function toLocalInput(iso) {
    if (!iso) return '';
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
        timeZone: CHURCH_TIMEZONE, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).formatToParts(new Date(iso)).map((p) => [p.type, p.value]));
    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

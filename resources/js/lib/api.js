const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/** fetch wrapper: JSON in/out, CSRF, throws Error with .status and .data on non-2xx. */
export async function api(url, { method = 'GET', body, signal, keepalive } = {}) {
    const res = await fetch(url, {
        method,
        signal,
        keepalive,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf(),
            ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });
    const data = res.status === 204 ? null : await res.json().catch(() => null);
    if (!res.ok) {
        const err = new Error(data?.message || res.statusText);
        err.status = res.status;
        err.data = data;
        throw err;
    }
    return data;
}

/** Toast with an optional leading icon: 'trophy' | 'check' | 'alert' | 'wifi-off' (see partials/toast). */
export const toast = (msg, icon = null) => window.dispatchEvent(new CustomEvent('toast', { detail: { msg, icon } }));

export const uuid = () =>
    crypto.randomUUID?.() ??
    '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
        (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16),
    );

export const LBS = 2.20462;

/** kg (storage) -> display number in the user's unit, 1 decimal max. */
export const toDisplay = (kg, unit = window.Angkat?.unit) => {
    if (kg === null || kg === undefined || kg === '') return '';
    const v = unit === 'lbs' ? kg * LBS : kg;
    return Math.round(v * 10) / 10;
};

/** display number -> kg (storage), 2 decimals. */
export const fromDisplay = (value, unit = window.Angkat?.unit) => {
    if (value === '' || value === null || value === undefined || Number.isNaN(Number(value))) return null;
    const v = Number(value);
    return Math.round((unit === 'lbs' ? v / LBS : v) * 100) / 100;
};

const METERS = { km: 1000, mi: 1609.344 };

/** meters (storage) -> km/mi display number, 2 decimals max. */
export const toDistance = (m, unit = window.Angkat?.distUnit) => (m ? Math.round((m / (METERS[unit] ?? 1000)) * 100) / 100 : '');

/** km/mi display number -> whole meters (storage). */
export const fromDistance = (value, unit = window.Angkat?.distUnit) =>
    value === '' || value === null || Number.isNaN(Number(value)) ? null : Math.round(Number(value) * (METERS[unit] ?? 1000));

/** Number for display text (not inputs): locale decimal comma, max 1 decimal. */
export const fmtNum = (v) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString(window.Angkat?.locale === 'en' ? 'en-US' : 'id-ID', { maximumFractionDigits: 1 }));

/** Same cap as App\Support\Formula::E1RM_MAX_REPS: Epley is unreliable past 12 reps. */
export const E1RM_MAX_REPS = 12;

export const e1rm = (weight, reps) => (weight > 0 && reps > 0 ? Math.round(weight * (1 + reps / 30) * 2) / 2 : 0);

export const fmtClock = (s) => {
    s = Math.max(0, Math.floor(s));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = String(s % 60).padStart(2, '0');
    return h ? `${h}:${String(m).padStart(2, '0')}:${sec}` : `${m}:${sec}`;
};

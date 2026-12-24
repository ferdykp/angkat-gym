import { api, toast } from './api.js';
import { db } from './db.js';

/**
 * Outbox keyed by workout uuid: only the latest write per workout matters because
 * every sync sends the full state and the server endpoint is idempotent.
 */
let flushing = null;

// Failed items stay on the device (never silently deleted) but are not counted as "syncing".
const pending = () => db.outbox.filter((i) => !i.failed).count();
const announce = async () => window.dispatchEvent(new CustomEvent('sync-pending', { detail: await pending() }));

/** True while a quit (delete) for this workout is still waiting to reach the server. */
export const pendingDelete = async (uuid) => (await db.outbox.get(uuid))?.op === 'delete';

export async function enqueue(uuid, op, payload = null) {
    await db.outbox.put({ uuid, op, payload, at: Date.now() });
    await announce();
    return flush();
}

/** Sends pending writes. Resolves with the server response of each uuid that succeeded. */
export function flush() {
    if (flushing) return flushing;
    flushing = (async () => {
        const results = {};
        if (!navigator.onLine) return results;
        for (const item of await db.outbox.orderBy('at').toArray()) {
            if (item.failed) continue; // a newer write replaces the item without the flag and retries it
            try {
                results[item.uuid] =
                    item.op === 'delete'
                        ? await api(`/workouts/${item.uuid}`, { method: 'DELETE' })
                        : await api(`/workouts/${item.uuid}/sync`, { method: 'PUT', body: item.payload });
                // Only remove if no newer write arrived while this one was in flight.
                const current = await db.outbox.get(item.uuid);
                if (current?.at === item.at) await db.outbox.delete(item.uuid);
                // A finished workout is now safe on the server; drop the local copy.
                if (item.payload?.status === 'finished' || item.op === 'delete') await db.sessions.delete(item.uuid);
            } catch (e) {
                // 4xx other than auth/CSRF/rate-limit will not succeed by retrying: keep it, flag it, tell the user.
                if (e.status >= 400 && e.status < 500 && ![401, 408, 419, 429].includes(e.status)) {
                    await db.outbox.update(item.uuid, { failed: e.status, error: e.data?.message ?? null });
                    toast(window.Angkat?.i18n?.syncFailed ?? e.data?.message ?? 'Sync failed', 'alert');
                    console.warn('Workout sync rejected', item.uuid, e.status, JSON.stringify(e.data));
                } else break; // offline or server error: retry later, keep order
            }
        }
        await announce();
        return results;
    })().finally(() => (flushing = null));
    return flushing;
}

export function startAutoSync() {
    addEventListener('online', flush);
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && flush());
    setInterval(async () => (await pending()) && flush(), 30_000);
    flush();
}

import { api, toast, uuid } from './api';
import { deleteSession, openSessions, saveSession } from './db';
import { toPayload } from './state';
import { enqueue } from './sync';

export const persist = async (state) => {
    await saveSession(state);
    return enqueue(state.uuid, 'sync', toPayload(state));
};

const withKeys = (state) => ({
    ...state,
    exercises: state.exercises.map((e, i) => ({ previous: [], note: null, key: `e${i}-${e.exercise_id}-${Date.now()}`, ...e })),
});

/**
 * Start a workout from a routine template (or empty). Online: server builds it with
 * previous-session prefill. Offline: built locally from the template and synced later.
 */
export async function startWorkout(template = null) {
    const open = await openSessions();
    if (open.length && !confirm(window.Angkat.i18n.replaceSession)) {
        location.href = `/session?id=${open[0].uuid}`;
        return;
    }
    for (const s of open) {
        await deleteSession(s.uuid);
        await enqueue(s.uuid, 'delete');
    }

    const id = uuid();
    let state;
    try {
        state = await api('/workouts', { method: 'POST', body: { client_uuid: id, routine_id: template?.routine_id ?? null } });
    } catch (e) {
        if (e.status && e.status < 500) return toast(e.message);
        state = {
            uuid: id,
            name: template?.name ?? window.Angkat.i18n.freeWorkout,
            routine_id: template?.routine_id ?? null,
            status: 'active',
            started_at: new Date().toISOString(),
            elapsed_seconds: 0,
            exercises: template?.exercises ?? [],
        };
        await saveSession(withKeys(state));
        await enqueue(id, 'sync', toPayload(state));
    }
    await saveSession(withKeys(state));
    location.href = `/session?id=${id}`;
}

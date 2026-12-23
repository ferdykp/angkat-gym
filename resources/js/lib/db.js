import Dexie from 'dexie';

/** IndexedDB: live sessions (full client state) and an outbox of pending server writes. */
export const db = new Dexie('angkat');
db.version(1).stores({
    sessions: 'uuid, status, user, updated_at',
    outbox: 'uuid, at',
});

const user = () => window.Angkat?.user ?? null;

export const saveSession = (state) => db.sessions.put({ ...state, user: user(), updated_at: Date.now() });
export const getSession = (uuid) => db.sessions.get(uuid);
export const deleteSession = (uuid) => db.sessions.delete(uuid);

/** Unfinished sessions of the current user, newest first. */
export const openSessions = async () =>
    (await db.sessions.where('user').equals(user() ?? -1).toArray())
        .filter((s) => s.status !== 'finished')
        .sort((a, b) => b.updated_at - a.updated_at);

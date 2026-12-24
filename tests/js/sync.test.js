import 'fake-indexeddb/auto';
import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

// Browser globals sync.js / api.js touch.
globalThis.window = Object.assign(new EventTarget(), { Angkat: { user: 1, i18n: {} } });
globalThis.document = { querySelector: () => null };
Object.defineProperty(globalThis, 'navigator', { value: { onLine: true }, configurable: true });
console.warn = () => {};

const { db } = await import('../../resources/js/lib/db.js');
const { enqueue, flush, pendingDelete } = await import('../../resources/js/lib/sync.js');

let calls;
/** Queue of responses: a status number, or a function run while the request is "in flight". */
let responses;
globalThis.fetch = async (url, { method }) => {
    calls.push(`${method} ${url}`);
    const next = responses.shift() ?? 200;
    const status = typeof next === 'function' ? await next() : next;
    return new Response(status === 204 ? null : JSON.stringify({ message: `status ${status}` }), { status });
};

const payload = (status = 'active') => ({ name: 'W', status, exercises: [] });

beforeEach(async () => {
    calls = [];
    responses = [];
    navigator.onLine = true;
    await db.outbox.clear();
    await db.sessions.clear();
});

test('a successful sync empties the outbox; a finished one also drops the local session', async () => {
    await db.sessions.put({ uuid: 'a', status: 'finished', user: 1 });
    await enqueue('a', 'sync', payload('finished'));

    assert.deepEqual(calls, ['PUT /workouts/a/sync']);
    assert.equal(await db.outbox.count(), 0);
    assert.equal(await db.sessions.get('a'), undefined);
});

test('an active sync keeps the local session', async () => {
    await db.sessions.put({ uuid: 'a', status: 'active', user: 1 });
    await enqueue('a', 'sync', payload());

    assert.ok(await db.sessions.get('a'));
});

test('offline: nothing is sent and the write waits in the outbox', async () => {
    navigator.onLine = false;
    await enqueue('a', 'sync', payload());

    assert.deepEqual(calls, []);
    assert.equal(await db.outbox.count(), 1);
});

test('a server error keeps the item and stops, preserving order', async () => {
    navigator.onLine = false;
    await enqueue('a', 'sync', payload());
    await enqueue('b', 'sync', payload());
    navigator.onLine = true;
    responses = [500];
    await flush();

    assert.deepEqual(calls, ['PUT /workouts/a/sync']);
    assert.equal(await db.outbox.count(), 2);
});

test('a rejected (422) write is flagged and kept, never deleted, and a newer write retries it', async () => {
    responses = [422];
    await enqueue('a', 'sync', payload());

    const item = await db.outbox.get('a');
    assert.equal(item.failed, 422);
    await flush();
    assert.equal(calls.length, 1, 'flagged items are skipped');

    await enqueue('a', 'sync', payload());
    assert.equal(calls.length, 2);
    assert.equal(await db.outbox.count(), 0);
});

test('auth/CSRF/rate-limit errors are retried later, not flagged', async () => {
    for (const status of [401, 419, 429]) {
        await db.outbox.clear();
        responses = [status];
        await enqueue('a', 'sync', payload());
        assert.equal((await db.outbox.get('a')).failed, undefined, `status ${status}`);
    }
});

test('a newer write arriving mid-flight is not removed with the old one', async () => {
    responses = [
        async () => {
            await db.outbox.put({ uuid: 'a', op: 'sync', payload: payload(), at: Date.now() + 1000 });
            return 200;
        },
    ];
    await enqueue('a', 'sync', payload());

    assert.equal(await db.outbox.count(), 1);
});

test('quit sends DELETE, replaces a pending sync and drops the local session', async () => {
    navigator.onLine = false;
    await db.sessions.put({ uuid: 'a', status: 'active', user: 1 });
    await enqueue('a', 'sync', payload());
    await enqueue('a', 'delete');
    assert.equal(await pendingDelete('a'), true);

    navigator.onLine = true;
    responses = [204];
    await flush();

    assert.deepEqual(calls, ['DELETE /workouts/a']);
    assert.equal(await db.sessions.get('a'), undefined);
    assert.equal(await pendingDelete('a'), false);
});

import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';

// Browser globals push.js / api.js touch.
globalThis.window = { Angkat: { user: 7, vapid: 'AQID-_8' } }; // base64url of [1, 2, 3, 251, 255]
globalThis.document = { querySelector: () => null };
const store = new Map();
globalThis.localStorage = { getItem: (k) => store.get(k) ?? null, setItem: (k, v) => store.set(k, String(v)), removeItem: (k) => store.delete(k) };

let permission, asked, existing, subscribedWith, unsubscribed, calls;
const sub = (endpoint) => ({ endpoint, toJSON: () => ({ endpoint, keys: { p256dh: 'p', auth: 'a' } }), unsubscribe: async () => (unsubscribed = true) });
globalThis.Notification = { get permission() { return permission; }, requestPermission: async () => ((asked = true), (permission = 'granted')) };
globalThis.PushManager = function () {};
Object.assign(window, { Notification, PushManager }); // in a browser window === globalThis
const pushManager = {
    getSubscription: async () => existing,
    subscribe: async (options) => ((subscribedWith = options), (existing = sub('https://push.example/new'))),
};
Object.defineProperty(globalThis, 'navigator', { value: { serviceWorker: { getRegistration: async () => ({ pushManager }) } }, configurable: true });
globalThis.fetch = async (url, { method, body }) => {
    calls.push([method, url, body && JSON.parse(body)]);
    return new Response(null, { status: 204 });
};

const { pushSubscription, pushUnsubscribe } = await import('../../resources/js/lib/push.js');

beforeEach(() => {
    store.clear();
    permission = 'default';
    asked = false;
    existing = null;
    subscribedWith = null;
    unsubscribed = false;
    calls = [];
});

test('does not ask for permission unless asked to', async () => {
    assert.equal(await pushSubscription(), null);
    assert.equal(asked, false);
    assert.deepEqual(calls, []);
});

test('subscribes with the VAPID key and registers the endpoint once', async () => {
    const s = await pushSubscription(true);
    assert.equal(asked, true);
    assert.equal(s.endpoint, 'https://push.example/new');
    assert.deepEqual([...subscribedWith.applicationServerKey], [1, 2, 3, 251, 255]);
    assert.equal(subscribedWith.userVisibleOnly, true);

    await pushSubscription(); // same endpoint already sent for this user
    assert.deepEqual(calls, [['POST', '/push/subscriptions', { endpoint: 'https://push.example/new', keys: { p256dh: 'p', auth: 'a' } }]]);
});

test('re-registers when another user signs in on the same browser', async () => {
    permission = 'granted';
    existing = sub('https://push.example/old');
    await pushSubscription();
    window.Angkat.user = 8;
    await pushSubscription();
    window.Angkat.user = 7;
    assert.equal(calls.length, 2);
});

test('unsubscribe tells the server and forgets the endpoint', async () => {
    permission = 'granted';
    existing = sub('https://push.example/old');
    await pushSubscription();
    await pushUnsubscribe();
    assert.equal(unsubscribed, true);
    assert.deepEqual(calls.at(-1), ['DELETE', '/push/subscriptions', { endpoint: 'https://push.example/old' }]);
    assert.equal(store.size, 0);
});

test('stays off without a VAPID key', async () => {
    window.Angkat.vapid = null;
    permission = 'granted';
    assert.equal(await pushSubscription(true), null);
    window.Angkat.vapid = 'AQID-_8';
});

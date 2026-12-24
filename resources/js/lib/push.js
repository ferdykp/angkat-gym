/* Web Push subscription for this browser. Server side: PushController, PushNotifier. */
import { api } from './api.js';

const base64Url = (s) => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (s.length % 4)) % 4)), (c) => c.charCodeAt(0));
const sentKey = () => `angkat.push.${window.Angkat?.user}`;

/** Subscribes (asking for permission only when `ask`) and registers the endpoint once per user. Null when unavailable. */
export async function pushSubscription(ask = false) {
    const key = window.Angkat?.vapid;
    if (!key || !('PushManager' in window) || !('Notification' in window)) return null;
    if (Notification.permission !== 'granted' && (!ask || (await Notification.requestPermission()) !== 'granted')) return null;
    const reg = await navigator.serviceWorker?.getRegistration();
    if (!reg) return null;
    const sub = (await reg.pushManager.getSubscription()) ?? (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64Url(key) }));
    if (localStorage.getItem(sentKey()) !== sub.endpoint) {
        await api('/push/subscriptions', { method: 'POST', body: sub.toJSON() });
        localStorage.setItem(sentKey(), sub.endpoint);
    }
    return sub;
}

export async function pushUnsubscribe() {
    const sub = await (await navigator.serviceWorker?.getRegistration())?.pushManager.getSubscription();
    if (!sub) return;
    await api('/push/subscriptions', { method: 'DELETE', body: { endpoint: sub.endpoint } }).catch(() => {});
    await sub.unsubscribe();
    localStorage.removeItem(sentKey());
}

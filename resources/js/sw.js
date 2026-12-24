/* Service worker: precached build assets, cached exercise images, offline pages. */
import { clientsClaim } from 'workbox-core';
import { ExpirationPlugin } from 'workbox-expiration';
import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { CacheFirst, NetworkFirst } from 'workbox-strategies';

precacheAndRoute(self.__WB_MANIFEST);
cleanupOutdatedCaches();
self.skipWaiting();
clientsClaim();

registerRoute(
    ({ url }) => /^\/(exercise-images|storage\/exercise-photos)\/.+\.(webp|jpe?g|png)$/.test(url.pathname) || url.pathname.startsWith('/icons/'),
    new CacheFirst({ cacheName: 'images', plugins: [new ExpirationPlugin({ maxEntries: 2500, maxAgeSeconds: 60 * 60 * 24 * 120 })] }),
);

registerRoute(
    ({ url, request }) => request.method === 'GET' && url.pathname.startsWith('/api/'),
    new NetworkFirst({ cacheName: 'api', networkTimeoutSeconds: 5 }),
);

const pages = new NetworkFirst({ cacheName: 'pages', networkTimeoutSeconds: 5 });
registerRoute(
    ({ request }) => request.mode === 'navigate',
    async (options) => {
        try {
            return await pages.handle(options);
        } catch {
            const url = new URL(options.request.url);
            // Any session uuid can be served by the cached session shell; state comes from IndexedDB.
            const shell = url.pathname === '/session' && (await caches.match('/session', { cacheName: 'pages', ignoreSearch: true }));
            return shell || (await caches.match('/offline', { cacheName: 'pages' })) || Response.error();
        }
    },
);

// Web Push (PushNotifier): rest over while the page slept, or the daily training reminder.
self.addEventListener('push', (event) => {
    const data = event.data?.json() ?? {};
    event.waitUntil(
        (async () => {
            const shown = await self.registration.getNotifications({ tag: data.tag });
            // The page was still awake and already alerted for this rest: replace quietly instead of buzzing twice.
            const quiet = data.kind === 'rest' && shown.some((n) => n.data?.rest_end === data.rest_end);
            const options = { body: data.body, tag: data.tag, icon: '/icons/icon-192.png', data: { url: data.url, rest_end: data.rest_end }, silent: quiet, renotify: !quiet && !!data.tag };
            if (!quiet) options.vibrate = [200, 100, 200];
            await self.registration.showNotification(data.title ?? 'Angkat', options);
        })(),
    );
});

// Workout notification buttons go to the open session (it re-shows the notification); a tap opens its url.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url ?? '/training';
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (list) => {
            const session = list.find((c) => c.url.includes('/session'));
            if (event.action) return session?.postMessage({ type: 'workout-action', action: event.action });
            if (new URL(url, self.location.origin).pathname === '/session' && session) return session.focus();
            const client = list[0];
            if (!client) return self.clients.openWindow(url);
            await client.focus();
            return client.navigate?.(url);
        }),
    );
});

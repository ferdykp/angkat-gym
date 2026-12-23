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

// Rest-timer notification: bring the open session back to the front.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => list.find((c) => c.url.includes('/session'))?.focus() ?? self.clients.openWindow('/training')),
    );
});

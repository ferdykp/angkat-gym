/** Registers the service worker, warms offline caches, and exposes the install prompt. */
let deferred = null;
const listeners = new Set();
const notify = () => listeners.forEach((fn) => fn());

addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferred = e;
    notify();
});
addEventListener('appinstalled', () => {
    deferred = null;
    notify();
});

const standalone = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const isIos = () => /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    addEventListener('load', async () => {
        await navigator.serviceWorker.register('/sw.js', { scope: '/' });
        await navigator.serviceWorker.ready;
        warm();
    });
}

// Logged out (login page after logout or account deletion): drop cached user pages and API data,
// so the next person on this device never gets them served offline.
if (!window.Angkat?.user && 'caches' in window) {
    caches.delete('pages');
    caches.delete('api');
}

/** Keep the session shell, offline page and exercise catalog cached (at most every 6 hours, per user). */
async function warm() {
    if (!window.Angkat?.user || !navigator.onLine) return;
    const key = `angkat:warm:${window.Angkat.user}`;
    const last = Number(localStorage.getItem(key) || 0);
    if (Date.now() - last < 6 * 3600_000) return;
    try {
        const pages = await caches.open('pages');
        await pages.addAll(['/session', '/offline', '/training']);
        await (await caches.open('api')).add('/api/exercises?all=1');
        localStorage.setItem(key, String(Date.now()));
    } catch {}
}

/** Alpine data: install button / banner. */
export const installPrompt = () => ({
    canInstall: false,
    ios: false,
    dismissed: localStorage.getItem('angkat:install-dismissed') === '1',
    init() {
        const update = () => {
            this.canInstall = !!deferred && !standalone();
            this.ios = isIos() && !standalone();
        };
        listeners.add(update);
        update();
    },
    get showBanner() {
        return !this.dismissed && (this.canInstall || this.ios);
    },
    async install() {
        if (!deferred) return;
        deferred.prompt();
        await deferred.userChoice;
        deferred = null;
        notify();
        this.dismiss();
    },
    dismiss() {
        this.dismissed = true;
        localStorage.setItem('angkat:install-dismissed', '1');
    },
});

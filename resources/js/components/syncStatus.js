/** Online flag + pending outbox count for the status bar. */
export default () => ({
    online: navigator.onLine,
    pending: 0,
    init() {
        addEventListener('online', () => (this.online = true));
        addEventListener('offline', () => (this.online = false));
        addEventListener('sync-pending', (e) => (this.pending = e.detail));
    },
});

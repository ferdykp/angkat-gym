/** Shows the top loading bar while the next page loads (links and form submits). */
const start = () => document.documentElement.classList.add('is-navigating');
const stop = () => document.documentElement.classList.remove('is-navigating');

document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target || a.hasAttribute('download')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.hash) || url.pathname.startsWith('/me/export')) return;
    start();
});
document.addEventListener('submit', (e) => !e.defaultPrevented && start());
addEventListener('pageshow', stop); // also covers back/forward cache restores


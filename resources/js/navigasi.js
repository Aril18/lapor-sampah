const body = document.body;
let progressTimer;

const startNavigation = () => {
    body.classList.add('is-navigating');
    clearTimeout(progressTimer);
    progressTimer = setTimeout(() => body.classList.remove('is-navigating'), 8000);
};

document.addEventListener('click', event => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol)) return;
    if (url.pathname === location.pathname && url.search === location.search) return;
    startNavigation();
});

document.addEventListener('submit', event => {
    if (!event.defaultPrevented && (!event.target.target || event.target.target === '_self')) startNavigation();
});

// Pulihkan navigasi dan foto akun bila browser membuka salinan halaman dari Back.
const accountKey = body.dataset.accountId ? 'lapor-account-version:' + body.dataset.accountId : null;
const activeAccountKey = 'lapor-active-account';
try {
    sessionStorage.setItem(activeAccountKey, body.dataset.accountId || '');
    if (accountKey) sessionStorage.setItem(accountKey, body.dataset.accountVersion);
} catch { /* Navigasi tetap berfungsi saat penyimpanan browser dibatasi. */ }

window.addEventListener('pageshow', event => {
    clearTimeout(progressTimer);
    body.classList.remove('is-navigating');
    if (!event.persisted) return;
    try {
        const accountChanged = sessionStorage.getItem(activeAccountKey) !== (body.dataset.accountId || '');
        const profileChanged = accountKey && sessionStorage.getItem(accountKey) !== body.dataset.accountVersion;
        if (accountChanged || profileChanged) location.reload();
    } catch { /* Tidak perlu memuat ulang bila penyimpanan tidak tersedia. */ }
});

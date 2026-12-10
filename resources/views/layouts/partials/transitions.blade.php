{{-- Listener harus terpasang sebelum render pertama, sebelum modul Vite dijalankan.
     https://developer.chrome.com/docs/web-platform/view-transitions/cross-document --}}
<style>
    @view-transition { navigation: auto; }
    @media (prefers-reduced-motion: reduce) {
        ::view-transition-old(root), ::view-transition-new(root) { animation: none; }
    }
</style>
<script>
    for (const eventName of ['pageswap', 'pagereveal']) {
        window.addEventListener(eventName, event => {
            // Transisi boleh dibatalkan browser ketika navigasi berubah.
            event.viewTransition?.ready.catch(() => {});
        });
    }
</script>

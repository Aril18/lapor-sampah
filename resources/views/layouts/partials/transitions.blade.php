{{-- Listener harus terpasang sebelum render pertama, sebelum modul Vite dijalankan.
     https://developer.chrome.com/docs/web-platform/view-transitions/cross-document --}}
<style>
    @media (prefers-reduced-motion: no-preference) {
        @view-transition { navigation: auto; }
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

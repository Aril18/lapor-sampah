import './bootstrap';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { StrictMode } from 'react';

const pages = import.meta.glob('./Pages/**/*.jsx');

createInertiaApp({
    title: title => title ? `${title} - Lapor Sampah` : 'Lapor Sampah',
    resolve: name => {
        const load = pages[`./Pages/${name}.jsx`];
        if (!load) throw new Error(`Halaman React belum tersedia: ${name}`);
        return load();
    },
    setup({ el, App, props }) {
        createRoot(el).render(<StrictMode><App {...props}/></StrictMode>);
    },
    progress: { color: '#b3e578', showSpinner: false },
});

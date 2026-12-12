import { Link } from '@inertiajs/react';

// Saat ini hanya daftar laporan yang memakai React. Tujuan Blade tetap memakai <a>.
export default function ReportLink(props) {
    return <Link {...props} data-report-link viewTransition={!window.matchMedia('(prefers-reduced-motion: reduce)').matches}/>;
}

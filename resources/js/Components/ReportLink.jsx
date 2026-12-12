import { Link } from '@inertiajs/react';

// Navigasi antarhalaman React dengan transisi yang mengikuti pengaturan perangkat.
export default function ReportLink(props) {
    return <Link {...props} data-report-link viewTransition={!window.matchMedia('(prefers-reduced-motion: reduce)').matches}/>;
}

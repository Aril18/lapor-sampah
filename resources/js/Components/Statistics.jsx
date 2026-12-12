import { usePage } from '@inertiajs/react';
import Icon from './Icon';
import ReportLink from './ReportLink';
import { useTranslations } from '../hooks/useTranslations';

export default function Statistics({ counts }) {
    const { urls, locale, filters } = usePage().props;
    const t = useTranslations();
    return <div className="statistics-grid" aria-label={t('Ringkasan status laporan')}>{[
        ['Baru', 'new', 'report', 'Menunggu penanganan'],
        ['Ditangani', 'progress', 'clock', 'Dalam proses penanganan'],
        ['Selesai', 'done', 'check', 'Penanganan telah selesai'],
    ].map(([status, variant, icon, description], index) => <ReportLink key={status} className={`stat-card stat-${variant} ${filters?.status === status ? 'is-selected' : ''}`} href={`${urls.reports}?${new URLSearchParams({ status })}`} style={{ '--card-delay': `${index * 75}ms` }}><span className="stat-label"><span className="stat-icon"><Icon name={icon}/></span>{t(status)}</span><strong className="stat-number">{new Intl.NumberFormat(locale).format(counts[status])}</strong><span className="stat-description">{t(description)}</span></ReportLink>)}</div>;
}

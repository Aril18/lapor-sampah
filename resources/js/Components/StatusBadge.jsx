import { useTranslations } from '../hooks/useTranslations';

export const reportStatuses = ['Baru', 'Ditangani', 'Selesai'];
export const statusVariants = { Baru: 'new', Ditangani: 'progress', Selesai: 'done' };

export default function StatusBadge({ status }) {
    const t = useTranslations();
    return <span className={`status-badge status-${statusVariants[status] ?? 'neutral'}`}><span aria-hidden="true"/>{t(status)}</span>;
}

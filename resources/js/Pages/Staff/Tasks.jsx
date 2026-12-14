import { Head, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import { pickupLabels, wasteLabels } from '../Pickups/labels';
import { useTranslations } from '../../hooks/useTranslations';

export default function Tasks({ tasks, counts, filter }) {
    const t = useTranslations();
    const { auth, urls, locale } = usePage().props;
    const date = value => value ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(value)) : '—';
    return <><Head title={t('Tugas saya')}/><div className="container app-page pickup-page worker-page">
        <div className="page-heading"><div><p className="eyebrow">{t('RUANG PETUGAS')}</p><h1>{t('Tugas penjemputan saya')}</h1><p>{t('Halo, :name. Berikut tugas penjemputan yang ditugaskan kepadamu.', { name: auth.name })}</p></div><span className="pickup-status">{t('Petugas')}</span></div>
        <section className="billing-money-grid" aria-label={t('Status penjemputan')}>{Object.entries(counts).map(([key, count]) => <ReportLink href={`${urls.workerTasks}?status=${key}`} className="billing-money-card" key={key}><span>{t(pickupLabels[key])}</span><strong>{count}</strong></ReportLink>)}</section>
        <nav className="pickup-filters" aria-label={t('Status penjemputan')}><ReportLink className={`button button-small ${filter ? 'button-outline' : 'button-forest'}`} href={urls.workerTasks}>{t('Semua tugas')}</ReportLink>{Object.keys(counts).map(key => <ReportLink key={key} href={`${urls.workerTasks}?status=${key}`} className={`button button-small ${filter === key ? 'button-forest' : 'button-outline'}`}>{t(pickupLabels[key])}</ReportLink>)}</nav>
        <section className="form-panel"><h2>{t('Daftar tugas')}</h2>{tasks.data.length ? tasks.data.map(task => <article className="pickup-row" key={task.id}><div><small>{task.number}</small><h3><ReportLink href={task.detailUrl}>{t(wasteLabels[task.wasteType])}</ReportLink></h3><p>{task.location}</p><p>{date(task.scheduledAt)} WITA</p></div><span className="pickup-status">{t(pickupLabels[task.status])}</span><ReportLink className="button button-outline button-small" href={task.detailUrl}>{t('Buka tugas')}</ReportLink></article>) : <p className="empty-state">{t('Belum ada tugas yang sesuai. Tugas baru akan muncul setelah ditetapkan admin.')}</p>}<div className="button-group">{tasks.previousUrl && <ReportLink href={tasks.previousUrl} className="button button-outline">{t('Sebelumnya')}</ReportLink>}{tasks.nextUrl && <ReportLink href={tasks.nextUrl} className="button button-outline">{t('Berikutnya')}</ReportLink>}</div></section>
    </div></>;
}
Tasks.layout = page => <AppLayout>{page}</AppLayout>;

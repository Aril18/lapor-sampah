import { Head, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import Statistics from '../../Components/Statistics';
import StatusBadge from '../../Components/StatusBadge';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Dashboard({ counts, reports, queue, userCount }) {
    const { auth, urls } = usePage().props;
    const t = useTranslations();
    const total = Object.values(counts).reduce((a, b) => a + b, 0);
    const rate = total ? Math.round(counts.Selesai / total * 100) : 0;
    return <>
        <Head title={t('Dashboard admin')}/>
        <div className="container app-page admin-dashboard">
            <div className="page-heading admin-welcome"><div><p className="eyebrow">{t('PANTAU. TANGANI. SELESAIKAN.')}</p><h1>{t('Dashboard admin')}</h1><p>{t('Halo, :name. Pantau laporan warga dan kelola perkembangannya.', { name: auth.name })}</p></div><ReportLink className="button button-lime" href={urls.reports}>{t('Kelola laporan')}</ReportLink><span className="admin-welcome-emblem" aria-hidden="true"><Icon/></span></div>
            <section className="admin-metrics" aria-label={t('Ringkasan pengelolaan')}>{[
                ['report', 'Total laporan warga', total, 'Seluruh laporan yang tercatat'],
                ['users', 'Pengguna terdaftar', userCount, 'Warga yang ikut berpartisipasi'],
                ['activity', 'Tingkat penyelesaian', `${rate}%`, t(':count laporan selesai', { count: counts.Selesai })],
            ].map(([icon, label, value, note]) => <div key={label}><span className="admin-metric-icon"><Icon name={icon}/></span><span>{t(label)}</span><strong>{value}</strong><small>{t(note)}</small></div>)}</section>
            <Statistics counts={counts}/>
            <div className="admin-dashboard-grid"><section className="admin-card admin-queue" aria-labelledby="queue-title"><div className="admin-card-heading"><div><p className="eyebrow">{t('PRIORITAS HARI INI')}</p><h2 id="queue-title">{t('Antrean penanganan')}</h2></div><span className="admin-count-pill">{t(':count aktif', { count: counts.Baru + counts.Ditangani })}</span></div><p className="admin-card-description">{t('Laporan baru didahulukan, dengan laporan terlama di urutan atas.')}</p>
                {queue.length ? queue.map(report => <article className="admin-queue-item" key={report.id}><div><span className="admin-report-number">#{String(report.id).padStart(4, '0')}</span><h3><ReportLink href={report.detailUrl}>{report.title}</ReportLink></h3><p className="report-location">{report.location}</p><span className="report-author">{t('Oleh')} {report.author}</span></div><div className="admin-queue-actions"><StatusBadge status={report.status}/><ReportLink className="text-link" href={report.detailUrl}>{t('Tinjau laporan')}</ReportLink></div></article>) : <div className="empty-state admin-queue-empty"><span className="empty-symbol" aria-hidden="true"/><h3>{t('Antrean sedang kosong.')}</h3><p>{t('Laporan berstatus Baru dan Ditangani akan muncul di sini.')}</p></div>}
                <ReportLink className="admin-card-footer" href={urls.reports}>{t('Buka seluruh laporan')}</ReportLink>
            </section><section className="admin-card admin-distribution" aria-labelledby="distribution-title"><p className="eyebrow">{t('GAMBARAN KESELURUHAN')}</p><h2 id="distribution-title">{t('Ringkasan penanganan')}</h2><div className="admin-completion-ring" style={{ '--completion': `${rate}%` }} aria-hidden="true"><div><strong>{rate}<small>%</small></strong><span>{t('Selesai')}</span></div></div><p className="admin-completion-caption">{t(':done dari :total laporan telah selesai.', { done: counts.Selesai, total })}</p><div className="admin-distribution-list">{Object.entries(counts).map(([status, count], index) => <div key={status}><div className="admin-distribution-label"><StatusBadge status={status}/><strong>{count}</strong></div><div className="admin-progress-track" aria-hidden="true"><span className={`progress-${index}`} style={{ width: `${total ? count / total * 100 : 0}%` }}/></div></div>)}</div></section></div>
            <section className="report-directory admin-recent" aria-labelledby="admin-reports-title"><div className="directory-heading"><h2 id="admin-reports-title">{t('Laporan masuk terbaru')}</h2><ReportLink className="text-link" href={urls.reports}>{t('Lihat semua')}</ReportLink></div><div className="admin-report-list">{reports.length ? reports.map(report => <article className="directory-row" key={report.id}><div className="report-row-icon"><Icon name="report"/></div><div className="row-content"><h3><ReportLink href={report.detailUrl}>{report.title}</ReportLink></h3><p>{report.location}</p><span className="report-author">{t('Oleh')} {report.author}</span></div><StatusBadge status={report.status}/><ReportLink className="button button-outline button-small" href={report.detailUrl}>{t('Kelola')}</ReportLink></article>) : <div className="empty-state"><h3>{t('Belum ada laporan masuk.')}</h3><p>{t('Laporan yang dikirim pengguna akan ditampilkan di sini.')}</p></div>}</div></section>
        </div>
    </>;
}
Dashboard.layout = page => <AppLayout>{page}</AppLayout>;

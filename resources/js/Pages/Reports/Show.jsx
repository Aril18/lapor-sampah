import { useEffect, useRef } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import ReportMap from '../../Components/ReportMap';
import StatusBadge, { reportStatuses } from '../../Components/StatusBadge';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Show({ report }) {
    const t = useTranslations();
    const statusForm = useForm({});
    const deletion = useForm({});
    const dialog = useRef(null);
    const title = useRef(null);
    const hasPoint = report.latitude !== null && report.longitude !== null;
    const currentStep = reportStatuses.indexOf(report.status);
    useEffect(() => { title.current?.focus({ preventScroll: true }); }, [report.id]);
    const updateStatus = event => {
        event.preventDefault();
        if (statusForm.processing) return;
        statusForm.transform(() => ({ status: report.nextStatus, return_to: 'detail' }));
        statusForm.patch(report.statusUrl, { preserveScroll: true });
    };
    const remove = event => {
        event.preventDefault();
        if (deletion.processing) return;
        deletion.delete(report.deleteUrl, { onError: () => dialog.current?.close() });
    };

    return <>
        <Head title={report.title}/>
        <div className="container app-page feature-page report-details">
            <nav className="breadcrumbs" aria-label={t('Jejak halaman')}><ReportLink href="/laporan">{t('Daftar laporan')}</ReportLink><span aria-hidden="true">/</span><span aria-current="page">{t('Detail laporan')}</span></nav>
            <div className="detail-grid">
                <article className="detail-panel">
                    <div className="detail-top"><span className="eyebrow">{t('LAPORAN')} #{String(report.id).padStart(4, '0')}</span><StatusBadge status={report.status}/></div>
                    <h1 ref={title} tabIndex="-1">{report.title}</h1>
                    <dl className="report-metadata">
                        {report.author && <div><dt>{t('Dikirim oleh')}</dt><dd>{report.author}</dd></div>}
                        <div><dt>{t('Lokasi')}</dt><dd>{report.location}</dd></div>
                        <div><dt>{t('Dilaporkan')}</dt><dd><time dateTime={report.createdAt}>{report.createdLabel}</time></dd></div>
                        <div><dt>{t('Terakhir diperbarui')}</dt><dd><time dateTime={report.updatedAt}>{report.updatedLabel}</time></dd></div>
                    </dl>
                    <section className="report-evidence" aria-labelledby="evidence-title">
                        <h2 id="evidence-title" className="detail-section-title"><Icon name="camera"/>{t('Foto bukti sampah')}</h2>
                        {report.photoUrl ? <figure><a href={report.photoUrl} target="_blank" rel="noopener noreferrer"><img src={report.photoUrl} alt={t('Foto bukti untuk :title', { title: report.title })}/></a><figcaption><a className="text-link" href={report.photoUrl} target="_blank" rel="noopener noreferrer">{t('Buka foto di tab baru')}</a></figcaption></figure> : <p className="evidence-empty">{t('Belum ada foto bukti pada laporan ini.')}</p>}
                    </section>
                    <div className="detail-description"><h2>{t('Kondisi yang dilaporkan')}</h2><p>{report.description}</p></div>
                    <section className="report-map-panel" aria-labelledby="map-title">
                        <h2 id="map-title" className="detail-section-title"><Icon name="pin"/>{t('Titik lokasi sampah')}</h2>
                        {hasPoint ? <><ReportMap latitude={report.latitude} longitude={report.longitude}/><div className="map-detail-footer"><span>{report.latitude}, {report.longitude}</span><a className="text-link" href={`https://www.openstreetmap.org/?mlat=${report.latitude}&mlon=${report.longitude}#map=17/${report.latitude}/${report.longitude}`} target="_blank" rel="noopener noreferrer">{t('Buka peta di tab baru')}</a></div></> : <p className="map-empty">{t('Titik peta belum ditambahkan. Gunakan alamat dan patokan lokasi yang tertera pada laporan.')}</p>}
                    </section>
                    {(report.canEdit || report.canDelete) && <div className="detail-actions">{report.canEdit && <ReportLink className="button button-outline" href={report.editUrl}>{t('Edit laporan')}</ReportLink>}{report.canDelete && <button type="button" className="danger-link" onClick={() => dialog.current.showModal()}>{t('Hapus laporan')}</button>}</div>}
                    <FormErrors errors={deletion.errors}/>
                </article>
                <aside className="status-panel" aria-labelledby="progress-title">
                    <span className="settings-section-icon"><Icon name="activity"/></span><p className="eyebrow">{t('PERKEMBANGAN')}</p><h2 id="progress-title">{t('Status penanganan')}</h2>
                    <ol className="progress-list">{reportStatuses.map((status, step) => <li key={status} className={step <= currentStep ? 'step-reached' : ''} aria-current={status === report.status ? 'step' : undefined}><span className="progress-dot" aria-hidden="true"/><div><strong>{t(status)}</strong><p>{t(['Laporan sudah tercatat.', 'Penanganan sedang berlangsung.', 'Penanganan telah selesai.'][step])}</p></div></li>)}</ol>
                    <FormErrors errors={statusForm.errors}/>
                    {report.nextStatus ? (report.canUpdateStatus ? <form onSubmit={updateStatus} aria-busy={statusForm.processing}><button className="button button-forest button-full" disabled={statusForm.processing}>{t(statusForm.processing ? 'Memperbarui...' : 'Tandai :status', { status: t(report.nextStatus) })}</button></form> : <p className="completion-note">{t('Admin akan memperbarui status saat laporan ditangani.')}</p>) : <p className="completion-note">{t(report.status === 'Selesai' ? 'Terima kasih sudah ikut menjaga lingkungan.' : 'Status laporan dapat diperiksa kembali oleh pengelola.')}</p>}
                </aside>
            </div>
        </div>
        {report.canDelete && <dialog ref={dialog} className="confirmation-dialog" aria-labelledby="delete-title" onCancel={event => { if (deletion.processing) event.preventDefault(); }}><form onSubmit={remove} aria-busy={deletion.processing}><h2 id="delete-title">{t('Hapus laporan ini?')}</h2><p>{t('Laporan :title akan dihapus dari daftar. Tindakan ini menghapus data laporan.', { title: report.title })}</p><div className="form-actions"><button type="button" className="button button-outline" disabled={deletion.processing} onClick={() => dialog.current.close()}>{t('Batal')}</button><button className="button button-danger" disabled={deletion.processing}>{t(deletion.processing ? 'Menghapus...' : 'Ya, hapus laporan')}</button></div></form></dialog>}
    </>;
}

Show.layout = page => <AppLayout>{page}</AppLayout>;

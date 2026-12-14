import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import ReportMap from '../../Components/ReportMap';
import FormErrors from '../../Components/FormErrors';
import { pickupLabels, wasteLabels } from '../Pickups/labels';
import { useTranslations } from '../../hooks/useTranslations';

export default function Show({ task }) {
    const t = useTranslations();
    const { urls, locale } = usePage().props;
    const form = useForm({ status: task.status === 'scheduled' ? 'collecting' : 'completed', version: task.version, note: '' });
    const date = value => value ? new Intl.DateTimeFormat(locale, { dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(value)) : '—';
    return <><Head title={task.number}/><div className="container app-page pickup-page worker-page"><ReportLink className="text-link" href={urls.workerTasks}>{t('Tugas saya')}</ReportLink><div className="page-heading"><div><p className="eyebrow">{task.number}</p><h1>{t('Detail tugas penjemputan')}</h1></div><span className="pickup-status">{t(pickupLabels[task.status])}</span></div>
        <div className="pickup-detail-grid"><article className="form-panel"><h2>{t(wasteLabels[task.wasteType])}</h2><dl className="report-metadata"><div><dt>{t('Penerima layanan')}</dt><dd>{task.recipient}</dd></div><div><dt>{t('Perkiraan jumlah')}</dt><dd>{task.quantity}</dd></div><div><dt>{t('Lokasi')}</dt><dd>{task.location}</dd></div><div><dt>{t('Jadwal (WITA)')}</dt><dd>{date(task.scheduledAt)}</dd></div></dl><p className="pickup-description">{task.description}</p>{task.photoUrl && <img className="pickup-photo" src={task.photoUrl} alt={t('Foto bukti sampah')}/>}{task.latitude != null && task.longitude != null && <ReportMap latitude={task.latitude} longitude={task.longitude}/>}</article>
        <aside className="form-panel"><h2>{t('Proses penjemputan')}</h2>{task.sandbox && <p className="billing-sandbox">{t('Jadwal ini memakai pembayaran sandbox untuk latihan.')}</p>}{task.scheduleNote && <p className="pickup-description">{task.scheduleNote}</p>}
            {!task.verified && task.status !== 'completed' && <p className="notice notice-error">{t('Pembayaran perlu diperiksa admin sebelum tugas dilanjutkan.')}</p>}
            {task.verified && ['scheduled', 'collecting'].includes(task.status) && <form data-worker-progress onSubmit={event => {event.preventDefault();form.transform(data => ({...data, status: task.status === 'scheduled' ? 'collecting' : 'completed', version:task.version}));if (!form.processing) form.patch(task.progressUrl);}}><FormErrors errors={form.errors}/>{task.status === 'collecting' && <div className="form-field"><label htmlFor="completion_note">{t('Catatan penyelesaian')}</label><textarea id="completion_note" required rows="4" maxLength="1000" value={form.data.note} onChange={event => form.setData('note',event.target.value)}/></div>}<p className="field-hint">{t('Mulai penjemputan setelah waktu jadwal tiba. Hubungi admin jika jadwal perlu diubah.')}</p><button className="button button-forest" disabled={form.processing}>{t(task.status === 'scheduled' ? 'Mulai penjemputan' : 'Selesaikan penjemputan')}</button></form>}
            {task.completionNote && <div className="pickup-invoice"><h3>{t('Catatan penyelesaian')}</h3><p className="pickup-description">{task.completionNote}</p></div>}
        </aside></div></div></>;
}
Show.layout = page => <AppLayout>{page}</AppLayout>;

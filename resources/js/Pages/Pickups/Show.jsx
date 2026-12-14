import { Head, usePage } from '@inertiajs/react';
import CompletionEvidence from '../../Components/CompletionEvidence';
import SchedulePanel from './SchedulePanel';
import QuotePanel from './QuotePanel';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import ReportMap from '../../Components/ReportMap';
import { useTranslations } from '../../hooks/useTranslations';
import { pickupLabels, wasteLabels, pickupStatusLabel } from './labels';

export default function Show({ pickup, staff, tariffHint }) {
    const t = useTranslations();
    const { urls, locale } = usePage().props;
    return <><Head title={pickup.number}/><div className="container app-page pickup-page"><ReportLink href={urls.pickups} className="text-link">{t('Daftar penjemputan')}</ReportLink><div className="page-heading"><div><p className="eyebrow">{pickup.number}</p><h1>{t('Detail penjemputan')}</h1></div><span className="pickup-status">{t(pickupStatusLabel(pickup))}</span></div>
        <div className="pickup-detail-grid"><article className="form-panel"><h2>{t(wasteLabels[pickup.wasteType])}</h2><dl className="report-metadata"><div><dt>{t('Penerima layanan')}</dt><dd>{pickup.recipient}</dd></div><div><dt>{t('Perkiraan jumlah')}</dt><dd>{pickup.quantity}</dd></div><div><dt>{t('Lokasi')}</dt><dd>{pickup.location}</dd></div></dl><p className="pickup-description">{pickup.description}</p>{pickup.photoUrl && <img className="pickup-photo" src={pickup.photoUrl} alt={t('Foto bukti sampah')}/>}{pickup.latitude != null && pickup.longitude != null && <ReportMap latitude={pickup.latitude} longitude={pickup.longitude}/>}<CompletionEvidence completed={pickup.status === 'completed'} photoUrl={pickup.completionPhotoUrl} note={pickup.completionNote}/><section className="pickup-timeline"><h2>{t('Riwayat penjemputan')}</h2><ol>{pickup.events.map(event => <li key={event.id}><strong>{t(event.kind === 'quoted' ? 'Penawaran biaya' : pickupLabels[event.kind])}</strong><time>{new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Makassar'}).format(new Date(event.time))}</time>{event.details?.staff && <p>{event.details.staff} / {event.details.time}</p>}{event.details?.note && <p>{event.details.note}</p>}</li>)}</ol></section></article><aside className="form-panel"><h2>{t('Proses penjemputan')}</h2><p>{t(pickupStatusLabel(pickup))}</p><QuotePanel key={pickup.quoteVersion} pickup={pickup} tariffHint={tariffHint}/><SchedulePanel key={pickup.scheduleVersion} pickup={pickup} staff={staff}/></aside></div>
    </div></>;
}
Show.layout = page => <AppLayout>{page}</AppLayout>;

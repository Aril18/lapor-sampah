import { Head, usePage } from '@inertiajs/react';
import QuotePanel from './QuotePanel';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import ReportMap from '../../Components/ReportMap';
import { useTranslations } from '../../hooks/useTranslations';
import { pickupLabels, wasteLabels } from './labels';

export default function Show({ pickup }) {
    const t = useTranslations();
    const { urls } = usePage().props;
    return <><Head title={pickup.number}/><div className="container app-page pickup-page"><ReportLink href={urls.pickups} className="text-link">{t('Daftar penjemputan')}</ReportLink><div className="page-heading"><div><p className="eyebrow">{pickup.number}</p><h1>{t('Detail penjemputan')}</h1></div><span className="pickup-status">{t(pickupLabels[pickup.status])}</span></div>
        <div className="pickup-detail-grid"><article className="form-panel"><h2>{t(wasteLabels[pickup.wasteType])}</h2><dl className="report-metadata"><div><dt>{t('Penerima layanan')}</dt><dd>{pickup.recipient}</dd></div><div><dt>{t('Perkiraan jumlah')}</dt><dd>{pickup.quantity}</dd></div><div><dt>{t('Lokasi')}</dt><dd>{pickup.location}</dd></div></dl><p className="pickup-description">{pickup.description}</p>{pickup.photoUrl && <img className="pickup-photo" src={pickup.photoUrl} alt={t('Foto bukti sampah')}/>}{pickup.latitude != null && pickup.longitude != null && <ReportMap latitude={pickup.latitude} longitude={pickup.longitude}/>}</article><aside className="form-panel"><h2>{t('Proses penjemputan')}</h2><p>{t(pickupLabels[pickup.status])}</p><QuotePanel key={pickup.quoteVersion} pickup={pickup}/></aside></div>
    </div></>;
}
Show.layout = page => <AppLayout>{page}</AppLayout>;

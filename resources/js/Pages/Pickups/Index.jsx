import { Head, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import { useTranslations } from '../../hooks/useTranslations';
import { pickupLabels, wasteLabels, pickupStatusLabel } from './labels';

export default function Index({ items, filters }) {
    const t = useTranslations();
    const { auth, urls } = usePage().props;
    return <><Head title={t('Penjemputan')}/><div className="container app-page pickup-page">
        <div className="page-heading"><div><p className="eyebrow">{t('LAYANAN KEBERSIHAN')}</p><h1>{t(auth.isAdmin ? 'Kelola penjemputan' : 'Penjemputan saya')}</h1><p>{t('Ajukan penjemputan dan pantau prosesnya sampai selesai.')}</p></div>{!auth.isAdmin && <ReportLink href={urls.createPickup} className="button button-forest">{t('Ajukan penjemputan')}</ReportLink>}</div>
        <nav className="pickup-filters" aria-label={t('Status penjemputan')}><ReportLink className={`button button-small ${!filters.status ? 'button-forest' : 'button-outline'}`} href={urls.pickups}>{t('Semua status')}</ReportLink>{Object.entries(pickupLabels).map(([key,label]) => <ReportLink key={key} className={`button button-small ${filters.status === key ? 'button-forest' : 'button-outline'}`} href={`${urls.pickups}?status=${key}`}>{t(label)}</ReportLink>)}</nav>
        <section className="form-panel"><h2>{t('Daftar penjemputan')} <small>({items.total})</small></h2>{items.data.length ? items.data.map(item => <article className="pickup-row" key={item.id}><div><small>{item.number}</small><h3><ReportLink href={item.detailUrl}>{t(wasteLabels[item.wasteType])} · {item.quantity}</ReportLink></h3><p>{item.location}</p>{auth.isAdmin && <p>{item.recipient}</p>}</div><span className="pickup-status">{t(pickupStatusLabel(item))}</span><ReportLink href={item.detailUrl} className="text-link">{t('Lihat detail')}</ReportLink></article>) : <p className="empty-state">{t('Belum ada pengajuan penjemputan.')}</p>}
        <div className="button-group">{items.previousUrl && <ReportLink href={items.previousUrl} className="button button-outline">{t('Sebelumnya')}</ReportLink>}{items.nextUrl && <ReportLink href={items.nextUrl} className="button button-outline">{t('Berikutnya')}</ReportLink>}</div></section>
    </div></>;
}
Index.layout = page => <AppLayout>{page}</AppLayout>;

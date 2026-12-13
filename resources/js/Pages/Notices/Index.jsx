import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import FormErrors from '../../Components/FormErrors';
import { useTranslations } from '../../hooks/useTranslations';

function Notice({ item }) {
    const t = useTranslations();const { locale } = usePage().props;const form = useForm({});
    return <article className={`notice-row ${item.read ? '' : 'is-unread'}`}><div><ReportLink href={item.url}>{t(item.message,{...item.parameters,...(item.parameters.status ? {status:t(item.parameters.status)} : {})})}</ReportLink><time>{new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short',timeZone:'Asia/Makassar'}).format(new Date(item.time))}</time><FormErrors errors={form.errors}/></div>{!item.read && <button className="button button-outline button-small" disabled={form.processing} onClick={() => form.patch(item.readUrl)}>{t('Tandai dibaca')}</button>}</article>;
}
export default function Index({ notices, unreadOnly }) {
    const t = useTranslations();const { urls, unreadNoticeCount } = usePage().props;const form = useForm({});
    return <><Head title={t('Notifikasi')}/><div className="container app-page pickup-page"><div className="page-heading"><div><p className="eyebrow">{t('KABAR TERBARU')}</p><h1>{t('Notifikasi')}</h1><p>{t('Perubahan layanan dan pembayaran tersimpan di sini.')}</p></div><button className="button button-outline" disabled={form.processing || !unreadNoticeCount} onClick={() => form.patch(urls.readAllNotices)}>{t('Tandai semua dibaca')}</button></div><FormErrors errors={form.errors}/><div className="pickup-filters"><ReportLink className={`button ${unreadOnly ? 'button-outline' : 'button-forest'}`} href={urls.notices}>{t('Semua')}</ReportLink><ReportLink className={`button ${unreadOnly ? 'button-forest' : 'button-outline'}`} href={`${urls.notices}?unread=1`}>{t('Belum dibaca')} ({unreadNoticeCount})</ReportLink></div><section className="form-panel">{notices.data.length ? notices.data.map(item => <Notice item={item} key={item.id}/>) : <p className="empty-state">{t('Belum ada notifikasi.')}</p>}<div className="button-group">{notices.previousUrl && <ReportLink className="button button-outline" href={notices.previousUrl}>{t('Sebelumnya')}</ReportLink>}{notices.nextUrl && <ReportLink className="button button-outline" href={notices.nextUrl}>{t('Berikutnya')}</ReportLink>}</div></section></div></>;
}
Index.layout = page => <AppLayout>{page}</AppLayout>;

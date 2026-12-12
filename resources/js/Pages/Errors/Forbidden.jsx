import { Head, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import { useTranslations } from '../../hooks/useTranslations';

export default function Forbidden() {
    const t = useTranslations();
    const { auth, urls } = usePage().props;
    return <><Head title={t('Akses dibatasi')}/><div className="container app-page"><section className="empty-state form-panel"><p className="eyebrow">{t('AKSES DIBATASI')}</p><h1>{t('Halaman ini memerlukan izin akses.')}</h1><p>{t('Kamu dapat melihat dan mengelola laporan yang tersedia untuk akunmu.')}</p><ReportLink className="button button-forest" href={auth ? urls.reports : urls.login}>{t('Buka laporan saya')}</ReportLink></section></div></>;
}
Forbidden.layout = page => <AppLayout>{page}</AppLayout>;

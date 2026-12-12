import { useRef } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import BillingStatus, { rupiah } from '../../Components/BillingStatus';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Show({ invoice }) {
    const { urls } = usePage().props;
    const t = useTranslations();
    const cancellation = useForm({});
    const dialog = useRef(null);
    return <><Head title={invoice.title}/><div className="container app-page billing-page"><nav className="breadcrumbs" aria-label={t('Jejak halaman')}><ReportLink href={urls.billing}>{t('Tagihan')}</ReportLink><span>/</span><span>{t('Detail tagihan')}</span></nav>
        <div className="billing-detail-grid"><article className="form-panel billing-detail"><div className="detail-top"><p className="eyebrow">{t('TAGIHAN')}</p><BillingStatus status={invoice.status}/></div><p className="billing-number">{invoice.number}</p><h1>{invoice.title}</h1><p className="billing-total">{rupiah(invoice.amount)}</p><dl className="report-metadata"><div><dt>{t('Penerima tagihan')}</dt><dd>{invoice.recipient}</dd></div><div><dt>{t('Jenis layanan')}</dt><dd>{t(invoice.kind === 'monthly' ? 'Iuran bulanan' : 'Penjemputan sampah')}</dd></div>{invoice.period && <div><dt>{t('Periode iuran')}</dt><dd>{invoice.period}</dd></div>}<div><dt>{t('Jatuh tempo')}</dt><dd>{invoice.dueDate}{invoice.overdue && <span className="billing-overdue"> · {t('Lewat jatuh tempo')}</span>}</dd></div></dl>{invoice.description && <section className="detail-description"><h2>{t('Keterangan')}</h2><p>{invoice.description}</p></section>}
            <FormErrors errors={cancellation.errors}/>{invoice.canCancel && <div className="detail-actions"><button className="danger-link" onClick={() => dialog.current.showModal()}>{t('Batalkan tagihan')}</button></div>}
        </article><aside className="form-panel billing-payment"><span className="settings-section-icon"><Icon name="receipt"/></span><h2>{t('Pembayaran')}</h2><p>{t(invoice.status === 'paid' ? 'Pembayaran sudah dikonfirmasi.' : invoice.status === 'cancelled' ? 'Tagihan ini sudah dibatalkan.' : 'Tagihan menunggu pembayaran dari pengguna.')}</p></aside></div>
        {invoice.canCancel && <dialog ref={dialog} className="confirmation-dialog" aria-labelledby="cancel-title"><form onSubmit={event => { event.preventDefault(); if (!cancellation.processing) cancellation.patch(invoice.cancelUrl, { onFinish: () => dialog.current?.close() }); }}><h2 id="cancel-title">{t('Batalkan tagihan ini?')}</h2><p>{t('Tagihan yang dibatalkan tidak dapat dibayar.')}</p><div className="form-actions"><button type="button" className="button button-outline" disabled={cancellation.processing} onClick={() => dialog.current.close()}>{t('Batal')}</button><button className="button button-danger" disabled={cancellation.processing}>{t('Ya, batalkan')}</button></div></form></dialog>}
    </div></>;
}
Show.layout = page => <AppLayout>{page}</AppLayout>;

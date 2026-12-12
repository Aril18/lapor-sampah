import { useRef } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import BillingStatus, { rupiah } from '../../Components/BillingStatus';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Show({ invoice, gateway, payments }) {
    const { urls, locale } = usePage().props;
    const t = useTranslations();
    const cancellation = useForm({});
    const checkout = useForm({});
    const sync = useForm({});
    const dialog = useRef(null);
    const statusLabels = { creating: 'Sedang disiapkan', pending: 'Menunggu pembayaran', paid: 'Lunas', failed: 'Gagal', expired: 'Kedaluwarsa', review: 'Perlu ditinjau' };
    const date = value => new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(value));
    return <><Head title={invoice.title}/><div className="container app-page billing-page"><nav className="breadcrumbs" aria-label={t('Jejak halaman')}><ReportLink href={urls.billing}>{t('Tagihan')}</ReportLink><span>/</span><span>{t('Detail tagihan')}</span></nav>
        <div className="billing-detail-grid"><article className="form-panel billing-detail"><div className="detail-top"><p className="eyebrow">{t('TAGIHAN')}</p><BillingStatus status={invoice.status}/></div><p className="billing-number">{invoice.number}</p><h1>{invoice.title}</h1><p className="billing-total">{rupiah(invoice.amount)}</p><dl className="report-metadata"><div><dt>{t('Penerima tagihan')}</dt><dd>{invoice.recipient}</dd></div><div><dt>{t('Jenis layanan')}</dt><dd>{t(invoice.kind === 'monthly' ? 'Iuran bulanan' : 'Penjemputan sampah')}</dd></div>{invoice.period && <div><dt>{t('Periode iuran')}</dt><dd>{invoice.period}</dd></div>}<div><dt>{t('Jatuh tempo')}</dt><dd>{invoice.dueDate}{invoice.overdue && <span className="billing-overdue"> · {t('Lewat jatuh tempo')}</span>}</dd></div></dl>{invoice.description && <section className="detail-description"><h2>{t('Keterangan')}</h2><p>{invoice.description}</p></section>}
            <FormErrors errors={cancellation.errors}/>{invoice.canCancel && <div className="detail-actions"><button className="danger-link" onClick={() => dialog.current.showModal()}>{t('Batalkan tagihan')}</button></div>}
            {payments.length > 0 && <section className="billing-history" aria-labelledby="payment-history-title"><h2 id="payment-history-title">{t('Riwayat pembayaran')}</h2><ul>{payments.map(payment => <li key={payment.reference}><strong>{t(statusLabels[payment.status])}</strong>{payment.environment === 'sandbox' && <span> · {t('Uji coba')}</span>}<small>{payment.reference}</small><small>{date(payment.createdAt)}{payment.method && ` · ${payment.method.toUpperCase()}`}</small>{payment.checkedAt && <small>{t('Terakhir diperiksa')}: {date(payment.checkedAt)}</small>}</li>)}</ul></section>}
        </article><aside id="payment" className="form-panel billing-payment" tabIndex="-1"><span className="settings-section-icon"><Icon name="receipt"/></span><h2>{t('Pembayaran')}</h2>
            {(invoice.paymentEnvironment === 'sandbox' || (!invoice.paymentEnvironment && gateway.environment === 'sandbox')) && <span className="billing-sandbox">{t('Mode uji coba. Tidak ada uang asli yang ditagihkan.')}</span>}
            <p>{t(invoice.status === 'paid' ? 'Pembayaran sudah dikonfirmasi.' : invoice.status === 'cancelled' ? 'Tagihan ini sudah dibatalkan.' : invoice.status === 'review' ? 'Pembayaran perlu ditinjau pengelola. Hubungi pengelola untuk tindak lanjut.' : 'Tagihan menunggu pembayaran dari pengguna.')}</p>
            <FormErrors errors={checkout.errors}/><FormErrors errors={sync.errors}/>
            {invoice.receiptUrl && <ReportLink className="button button-forest button-full" href={invoice.receiptUrl}>{t('Lihat bukti pembayaran')}</ReportLink>}
            {invoice.canPay && <>
                {!gateway.available && <p className="notice notice-error">{t('Pembayaran online belum diaktifkan oleh pengelola.')}</p>}
                {invoice.paymentEnvironment && invoice.paymentEnvironment !== gateway.environment && <p className="notice notice-error">{t('Lingkungan pembayaran berbeda. Hubungi pengelola.')}</p>}
                <form onSubmit={event => { event.preventDefault(); if (!checkout.processing) checkout.post(invoice.payUrl); }} aria-busy={checkout.processing}><button className="button button-forest button-full" disabled={!gateway.available || checkout.processing || sync.processing || (!!invoice.paymentEnvironment && invoice.paymentEnvironment !== gateway.environment)}>{t(checkout.processing ? 'Menyiapkan pembayaran...' : 'Bayar melalui Midtrans')}</button></form>
            </>}
            {payments.length > 0 && <form onSubmit={event => { event.preventDefault(); if (!sync.processing) sync.post(invoice.syncUrl, { preserveScroll: true }); }} aria-busy={sync.processing}><button className="button button-outline button-full" disabled={sync.processing || checkout.processing}>{t(sync.processing ? 'Memeriksa pembayaran...' : 'Periksa pembayaran')}</button></form>}
        </aside></div>
        {invoice.canCancel && <dialog ref={dialog} className="confirmation-dialog" aria-labelledby="cancel-title"><form onSubmit={event => { event.preventDefault(); if (!cancellation.processing) cancellation.patch(invoice.cancelUrl, { onFinish: () => dialog.current?.close() }); }}><h2 id="cancel-title">{t('Batalkan tagihan ini?')}</h2><p>{t('Tagihan yang dibatalkan tidak dapat dibayar.')}</p><div className="form-actions"><button type="button" className="button button-outline" disabled={cancellation.processing} onClick={() => dialog.current.close()}>{t('Batal')}</button><button className="button button-danger" disabled={cancellation.processing}>{t('Ya, batalkan')}</button></div></form></dialog>}
    </div></>;
}
Show.layout = page => <AppLayout>{page}</AppLayout>;

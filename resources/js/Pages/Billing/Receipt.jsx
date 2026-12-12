import { Head, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import Icon from '../../Components/Icon';
import { rupiah } from '../../Components/BillingStatus';
import { useTranslations } from '../../hooks/useTranslations';

export default function Receipt({ receipt }) {
    const t = useTranslations();
    const { locale } = usePage().props;
    const confirmed = receipt.confirmedAt ? new Intl.DateTimeFormat(locale, { dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(receipt.confirmedAt)) : '—';
    return <><Head title={t('Bukti pembayaran')}/><div className="container app-page billing-page">
        <div className="billing-receipt-actions"><ReportLink href={receipt.detailUrl} className="text-link">{t('Kembali ke tagihan')}</ReportLink><button className="button button-forest" onClick={() => window.print()}>{t('Cetak / simpan PDF')}</button></div>
        <article className="form-panel billing-receipt" aria-labelledby="receipt-title"><div className="billing-receipt-heading"><span className="brand-mark" aria-hidden="true">ls.</span><strong>Lapor Sampah</strong><span className="settings-section-icon"><Icon name="check"/></span></div>
            <p className="eyebrow">{t('PEMBAYARAN TERVERIFIKASI')}</p><h1 id="receipt-title">{t('Bukti pembayaran')}</h1><p className="billing-number">{receipt.number}</p>
            {receipt.environment === 'sandbox' && <p className="billing-sandbox">{t('SIMULASI SANDBOX — bukan bukti pembayaran uang asli.')}</p>}
            <p className="billing-total">{rupiah(receipt.amount)}</p><h2>{receipt.title}</h2>
            <dl className="report-metadata"><div><dt>{t('Dibayarkan oleh')}</dt><dd>{receipt.payer}<small>{receipt.email}</small></dd></div><div><dt>{t('Jenis layanan')}</dt><dd>{t(receipt.kind === 'monthly' ? 'Iuran bulanan' : 'Penjemputan sampah')}</dd></div>{receipt.period && <div><dt>{t('Periode iuran')}</dt><dd>{receipt.period}</dd></div>}<div><dt>{t('Dikonfirmasi pada')}</dt><dd>{confirmed}</dd></div><div><dt>{t('Metode pembayaran')}</dt><dd>{receipt.method?.toUpperCase() ?? 'Midtrans'}</dd></div><div><dt>{t('Referensi pembayaran')}</dt><dd>{receipt.reference}</dd></div></dl>
            <p className="field-hint">{t('Simpan bukti ini untuk arsip pembayaran layanan kebersihan.')}</p>
        </article>
    </div></>;
}
Receipt.layout = page => <AppLayout>{page}</AppLayout>;

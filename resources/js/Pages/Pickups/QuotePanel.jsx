import { useForm, usePage } from '@inertiajs/react';
import FormErrors from '../../Components/FormErrors';
import ReportLink from '../../Components/ReportLink';
import { rupiah } from '../../Components/BillingStatus';
import { useTranslations } from '../../hooks/useTranslations';

export default function QuotePanel({ pickup, tariffHint }) {
    const t = useTranslations();
    const { auth } = usePage().props;
    const quote = useForm({amount: pickup.quote?.amount ?? '', note: pickup.quote?.note ?? '', version: pickup.quoteVersion});
    const decision = useForm({decision: 'accept', version: pickup.quoteVersion});
    const cancel = useForm({});
    const decide = choice => {
        if (decision.processing) return;
        decision.transform(data => ({...data, decision: choice, version: pickup.quoteVersion}));
        decision.post(pickup.decisionUrl);
    };
    return <section className="pickup-quote"><h2>{t('Penawaran biaya')}</h2>
        {pickup.quote ? <><p className="billing-total">{rupiah(pickup.quote.amount)}</p><p className="pickup-description">{pickup.quote.note}</p><small>{t('Versi penawaran')}: {pickup.quoteVersion}</small></> : <p className="field-hint">{t('Biaya belum ditentukan admin.')}</p>}
        {auth.isAdmin && ['submitted','quoted'].includes(pickup.status) && <form data-pickup-quote onSubmit={event => {event.preventDefault();quote.transform(data => ({...data, version: pickup.quoteVersion}));if (!quote.processing) quote.post(pickup.quoteUrl);}}><FormErrors errors={quote.errors}/>{tariffHint?.amount != null && <div className="pickup-tariff-hint"><p>{t('Acuan tarif')}: {rupiah(tariffHint.amount)}</p>{tariffHint.note && <p className="field-hint">{tariffHint.note}</p>}<button type="button" className="button button-outline button-small" onClick={() => quote.setData('amount',tariffHint.amount)}>{t('Gunakan acuan tarif')}</button></div>}<div className="form-field"><label htmlFor="amount">{t('Nominal (Rp)')}</label><input id="amount" type="number" min="1000" max="10000000" required value={quote.data.amount} onChange={event => quote.setData('amount',event.target.value)}/></div><div className="form-field"><label htmlFor="note">{t('Rincian biaya')}</label><textarea id="note" required maxLength="1000" rows="4" value={quote.data.note} onChange={event => quote.setData('note',event.target.value)}/></div><button className="button button-forest" disabled={quote.processing}>{t('Kirim penawaran biaya')}</button></form>}
        {!auth.isAdmin && pickup.status === 'quoted' && <div className="pickup-consent"><p className="field-hint">{t('Persetujuan membuat satu tagihan dengan nominal di atas.')}</p><FormErrors errors={decision.errors}/><div className="button-group"><button className="button button-forest" disabled={decision.processing || cancel.processing} onClick={() => decide('accept')}>{t('Setuju biaya')}</button><button className="button button-outline" disabled={decision.processing || cancel.processing} onClick={() => decide('decline')}>{t('Tolak dan batalkan')}</button></div></div>}
        {!auth.isAdmin && pickup.status === 'submitted' && <form onSubmit={event => {event.preventDefault();if (!cancel.processing) cancel.patch(pickup.cancelUrl);}}><FormErrors errors={cancel.errors}/><button className="button button-outline" disabled={cancel.processing}>{t('Batalkan pengajuan')}</button></form>}
        {pickup.invoice && <div className="pickup-invoice"><p>{t('Tagihan')}: {rupiah(pickup.invoice.amount)}</p><ReportLink href={pickup.invoice.url} className="button button-forest">{t('Lihat tagihan')}</ReportLink></div>}
    </section>;
}

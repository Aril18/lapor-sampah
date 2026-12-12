import { useTranslations } from '../hooks/useTranslations';

export const billingLabels = { unpaid: 'Belum dibayar', paid: 'Lunas', cancelled: 'Dibatalkan', review: 'Perlu ditinjau' };
export const billingVariants = { unpaid: 'new', paid: 'done', cancelled: 'neutral', review: 'progress' };
export function rupiah(amount) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(amount);
}
export default function BillingStatus({ status }) {
    const t = useTranslations();
    return <span className={`status-badge status-${billingVariants[status]}`}><span aria-hidden="true"/>{t(billingLabels[status])}</span>;
}

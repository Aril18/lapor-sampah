import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import BillingStatus, { billingLabels } from '../../Components/BillingStatus';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';
import { rupiah } from '../../Components/BillingStatus';

export default function Index({ invoices, counts, filters, totals, exportUrl }) {
    const { auth, urls } = usePage().props;
    const t = useTranslations();
    const [search, setSearch] = useState(filters);
    const [loading, setLoading] = useState(false);
    useEffect(() => setSearch(filters), [filters]);
    const submit = event => {
        event.preventDefault();
        router.get(urls.billing, search, { preserveState: true, preserveScroll: true, onStart: () => setLoading(true), onFinish: () => setLoading(false) });
    };
    return <>
        <Head title={t('Tagihan')}/>
        <div className="container app-page billing-page">
            <div className="page-heading feature-heading"><div className="feature-title-group"><span className="feature-heading-icon"><Icon name="receipt"/></span><div><p className="eyebrow">{t('LAYANAN KEBERSIHAN')}</p><h1>{t(auth.isAdmin ? 'Kelola tagihan' : 'Tagihan saya')}</h1><p>{t('Pantau iuran dan biaya penjemputan dalam satu tempat.')}</p></div></div>{auth.isAdmin && <div className="button-group"><a className="button button-outline" href={exportUrl} download>{t('Ekspor CSV')}</a><ReportLink className="button button-forest" href={urls.createInvoice}><Icon name="plus"/>{t('Buat tagihan')}</ReportLink></div>}</div>
            <section className="billing-money-grid" aria-label={t('Ringkasan pembayaran')}>{[['outstanding', 'Total belum dibayar'], ['productionPaid', 'Pembayaran produksi terverifikasi'], ['sandboxPaid', 'Pembayaran uji coba']].map(([key, label]) => <div className="billing-money-card" key={key}><span>{t(label)}</span><strong>{rupiah(totals[key])}</strong></div>)}</section>
            <div className="billing-statistics">{Object.entries(billingLabels).map(([status, label]) => <ReportLink key={status} href={`${urls.billing}?${new URLSearchParams({ status })}`} className={`billing-stat ${filters.status === status ? 'is-selected' : ''}`} aria-current={filters.status === status ? 'page' : undefined}><span>{t(label)}</span><strong>{counts[status]}</strong></ReportLink>)}</div>
            <section className="report-directory" aria-labelledby="billing-list-title"><div className="directory-heading"><h2 id="billing-list-title">{t(auth.isAdmin ? 'Daftar tagihan warga' : 'Tagihan untukmu')}</h2><span role="status">{t(':count tagihan', { count: invoices.total })}</span></div>
                <form className="filter-bar billing-filter" role="search" onSubmit={submit}><div className="filter-search"><label htmlFor="q">{t('Cari tagihan')}</label><input id="q" type="search" maxLength="100" value={search.q} onChange={event => setSearch({ ...search, q: event.target.value })} placeholder={t('Nomor atau judul tagihan')}/></div><div><label htmlFor="status">{t('Status')}</label><select id="status" value={search.status} onChange={event => setSearch({ ...search, status: event.target.value })}><option value="">{t('Semua status')}</option>{Object.entries(billingLabels).map(([status, label]) => <option key={status} value={status}>{t(label)}</option>)}</select></div><button className="button button-forest" disabled={loading}>{t('Terapkan')}</button></form>
                {(filters.q || filters.status) && <div className="filter-summary"><span>{t('Filter aktif')}</span><ReportLink className="text-link" href={urls.billing}>{t('Reset filter')}</ReportLink></div>}
                <div aria-busy={loading}>{invoices.data.length ? invoices.data.map(invoice => <article className="billing-row" key={invoice.id}><div className="billing-row-copy"><small>{invoice.number}{invoice.paymentEnvironment === 'sandbox' && ` · ${t('Uji coba')}`}</small><h3><ReportLink href={invoice.detailUrl}>{invoice.title}</ReportLink></h3>{auth.isAdmin && <p>{invoice.recipient}</p>}<p>{t('Jatuh tempo')}: {invoice.dueDate}{invoice.overdue && <span className="billing-overdue"> · {t('Lewat jatuh tempo')}</span>}</p></div><strong className="billing-amount">{rupiah(invoice.amount)}</strong><BillingStatus status={invoice.status}/><ReportLink className="button button-outline button-small" href={invoice.detailUrl}>{t('Lihat detail')}</ReportLink></article>) : <div className="empty-state"><Icon name="receipt"/><h3>{t('Belum ada tagihan yang cocok.')}</h3><p>{t(auth.isAdmin ? 'Buat tagihan untuk pengguna atau ubah filter pencarian.' : 'Tagihan dari pengelola akan muncul di sini.')}</p></div>}</div>
                {invoices.lastPage > 1 && <nav className="pagination" aria-label={t('Halaman tagihan')}><span>{t('Halaman :current dari :last', { current: invoices.currentPage, last: invoices.lastPage })}</span><div className="button-group">{invoices.previousUrl && <ReportLink className="button button-outline button-small" href={invoices.previousUrl}>{t('Sebelumnya')}</ReportLink>}{invoices.nextUrl && <ReportLink className="button button-outline button-small" href={invoices.nextUrl}>{t('Berikutnya')}</ReportLink>}</div></nav>}
            </section>
        </div>
    </>;
}
Index.layout = page => <AppLayout>{page}</AppLayout>;

import { useEffect, useRef, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import Icon from '../../Components/Icon';
import ReportLink from '../../Components/ReportLink';
import { useTranslations } from '../../hooks/useTranslations';

const statuses = [
    { label: 'Baru', variant: 'new', icon: 'report', description: 'Menunggu penanganan' },
    { label: 'Ditangani', variant: 'progress', icon: 'clock', description: 'Dalam proses penanganan' },
    { label: 'Selesai', variant: 'done', icon: 'check', description: 'Penanganan telah selesai' },
];

export default function Index({ reports, counts, filters }) {
    const { auth, urls, locale, errors } = usePage().props;
    const { url } = usePage();
    const t = useTranslations();
    const [search, setSearch] = useState(filters);
    const [loading, setLoading] = useState(false);
    const resultHeading = useRef(null);
    const requested = useRef(false);
    const filtered = filters.q !== '' || filters.status !== '';
    const number = value => new Intl.NumberFormat(locale).format(value);

    useEffect(() => setSearch(filters), [filters]);
    useEffect(() => {
        const start = router.on('start', () => { requested.current = true; setLoading(true); });
        const finish = router.on('finish', () => setLoading(false));
        return () => { start(); finish(); };
    }, []);
    useEffect(() => {
        if (requested.current) {
            resultHeading.current?.focus({ preventScroll: true });
            requested.current = false;
        }
    }, [url, reports]);

    function applyFilters(event) {
        event.preventDefault();
        router.get(urls.reports, search, {
            preserveState: true,
            preserveScroll: true,
            viewTransition: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        });
    }

    let emptyTitle = 'Lingkunganmu menunggu kepedulianmu.';
    let emptyDescription = 'Daftar ini akan terisi setelah laporan pertama dikirim.';
    let emptyButton = 'Buat laporan pertama';
    if (filtered) {
        emptyTitle = 'Belum ada yang cocok.';
        emptyDescription = 'Coba kata kunci lain atau tampilkan kembali semua status.';
        emptyButton = 'Tampilkan semua laporan';
    } else if (reports.total > 0) {
        emptyTitle = 'Halaman ini belum berisi laporan.';
        emptyDescription = 'Kembali ke awal daftar untuk melihat laporan yang tersedia.';
        emptyButton = 'Kembali ke daftar';
    }

    return <>
        <Head title={t(auth.isAdmin ? 'Daftar laporan' : 'Laporan saya')}/>
        <div className="container app-page report-workspace react-reports">
            {auth.isAdmin ? <div className="page-heading">
                <div><p className="eyebrow">{t('PANTAU LINGKUNGAN')}</p><h1>{t('Daftar laporan')}</h1><p>{t('Setiap kondisi tercatat. Setiap perkembangan bisa dipantau.')}</p></div>
                <ReportLink className="button button-forest" href={urls.createReport}>{t('Buat laporan')}<Icon name="plus"/></ReportLink>
            </div> : <section className="member-welcome">
                <div className="member-welcome-copy">
                    <p className="eyebrow light">{t('PANTAU LINGKUNGAN')}</p>
                    <h1>{t('Laporan saya')}</h1><p>{t('Setiap kondisi tercatat. Setiap perkembangan bisa dipantau.')}</p>
                    <ReportLink className="button button-lime" href={urls.createReport}>{t('Buat laporan')}<Icon name="plus"/></ReportLink>
                </div>
                <div className="member-welcome-visual" aria-hidden="true"><img src={urls.banjarImage} alt="" width="1774" height="887"/><span className="member-visual-stamp"><Icon/></span></div>
            </section>}

            <div className="statistics-grid" aria-label={t('Ringkasan status laporan')}>
                {statuses.map(({ label, variant, icon, description }, index) => <ReportLink
                    key={label} href={`${urls.reports}?${new URLSearchParams({ status: label })}`}
                    className={`stat-card stat-${variant} ${filters.status === label ? 'is-selected' : ''}`}
                    aria-current={filters.status === label ? 'page' : undefined} style={{ '--card-delay': `${index * 75}ms` }}>
                    <span className="stat-label"><span className="stat-icon"><Icon name={icon}/></span>{t(label)}</span>
                    <strong className="stat-number">{number(counts[label])}</strong><span className="stat-description">{t(description)}</span>
                </ReportLink>)}
            </div>

            <section className="report-directory" aria-labelledby="directory-title">
                <div className="directory-heading">
                    <h2 id="directory-title" ref={resultHeading} tabIndex="-1">{t(auth.isAdmin ? 'Laporan warga' : 'Laporan yang kamu kirim')}</h2>
                    <span role="status" aria-live="polite" aria-atomic="true">{t(filtered ? ':count laporan ditemukan' : ':count laporan', { count: number(reports.total) })}</span>
                </div>
                <form className="filter-bar" method="GET" action={urls.reports} role="search" onSubmit={applyFilters} aria-busy={loading}>
                    <div className="filter-search"><label htmlFor="q">{t('Cari laporan')}</label><input id="q" name="q" type="search" maxLength="255" value={search.q} onChange={event => setSearch({ ...search, q: event.target.value })} placeholder={t('Cari judul, lokasi, atau keterangan')}/></div>
                    <div><label htmlFor="status">{t('Status')}</label><select id="status" name="status" value={search.status} onChange={event => setSearch({ ...search, status: event.target.value })}>
                        <option value="">{t('Semua status')}</option>{statuses.map(({ label }) => <option key={label} value={label}>{t(label)}</option>)}
                    </select></div>
                    <div><label htmlFor="sort">{t('Urutkan')}</label><select id="sort" name="sort" value={search.sort} onChange={event => setSearch({ ...search, sort: event.target.value })}>
                        <option value="terbaru">{t('Terbaru')}</option><option value="terlama">{t('Terlama')}</option><option value="diperbarui">{t('Terakhir diperbarui')}</option>
                    </select></div>
                    <button className="button button-forest" type="submit" disabled={loading}>{t('Terapkan')}</button>
                </form>
                {Object.keys(errors).length > 0 && <div className="react-report-errors notice notice-error" role="alert">{Object.entries(errors).map(([key, error]) => <p key={key}>{error}</p>)}</div>}
                {(filtered || filters.sort !== 'terbaru') && <div className="filter-summary">
                    <span>{t('Filter aktif')}{filters.q && ` / ${filters.q}`}{filters.status && ` / ${t(filters.status)}`}</span><ReportLink className="text-link" href={urls.reports} preserveScroll>{t('Reset filter')}</ReportLink>
                </div>}

                <div key={url} className={`react-report-results ${loading ? 'is-loading' : ''}`} aria-busy={loading}>
                    {reports.data.length > 0 ? reports.data.map(report => <article className="directory-row" key={report.id}>
                        <div className={`report-row-icon ${report.photoUrl ? 'has-evidence' : ''}`}>{report.photoUrl ? <img src={report.photoUrl} alt="" loading="lazy"/> : <Icon name="pin"/>}</div>
                        <div className="row-content"><h3><ReportLink href={report.detailUrl}>{report.title}</ReportLink></h3><p>{report.location}</p><time dateTime={report.createdAt}>{t('Dilaporkan')} {report.createdLabel}</time></div>
                        <span className={`status-badge status-${statuses.find(status => status.label === report.status)?.variant ?? 'neutral'}`}><span aria-hidden="true"/>{t(report.status)}</span>
                        <ReportLink href={report.detailUrl} className="button button-outline button-small" aria-label={t('Detail :title', { title: report.title })}>{t('Lihat detail')}</ReportLink>
                    </article>) : <div className="empty-state">
                        <span className="empty-symbol" aria-hidden="true"/><h3>{t(emptyTitle)}</h3><p>{t(emptyDescription)}</p>
                        {filtered || reports.total > 0 ? <ReportLink href={urls.reports} className="button button-outline">{t(emptyButton)}</ReportLink> : <ReportLink href={urls.createReport} className="button button-forest">{t(emptyButton)}</ReportLink>}
                    </div>}
                </div>
                {reports.lastPage > 1 && <nav className="pagination" aria-label={t('Halaman daftar laporan')}>
                    <span>{t('Halaman :current dari :last', { current: number(reports.currentPage), last: number(reports.lastPage) })}</span>
                    <div className="button-group">
                        {reports.previousUrl && <ReportLink className="button button-outline button-small" rel="prev" href={reports.previousUrl} preserveScroll>{t('Sebelumnya')}</ReportLink>}
                        {reports.nextUrl && <ReportLink className="button button-outline button-small" rel="next" href={reports.nextUrl} preserveScroll>{t('Berikutnya')}</ReportLink>}
                    </div>
                </nav>}
            </section>
        </div>
    </>;
}

Index.layout = page => <AppLayout>{page}</AppLayout>;

import { useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { useTranslations } from '../hooks/useTranslations';
import Icon from '../Components/Icon';
import ReportLink from '../Components/ReportLink';

const statuses = ['Baru', 'Ditangani', 'Selesai'];

export default function AppLayout({ children }) {
    const { props, url, component } = usePage();
    const { auth, urls, locale, csrfToken, flash, unreadNoticeCount } = props;
    const t = useTranslations();
    const [menuOpen, setMenuOpen] = useState(() => !window.matchMedia('(max-width: 1023px)').matches);
    const [leaving, setLeaving] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);
    const home = component === 'Home';
    const admin = !!auth?.isAdmin && !home;
    const worker = !!auth?.isStaff;
    const path = new URL(url, location.origin).pathname;
    const reportList = component === 'Reports/Index';
    const selectedStatus = props.filters?.status ?? '';

    useEffect(() => {
        const media = window.matchMedia('(max-width: 1023px)');
        const resetMenu = () => setMenuOpen(!media.matches);
        media.addEventListener('change', resetMenu);
        return () => media.removeEventListener('change', resetMenu);
    }, []);

    useEffect(() => {
        setMenuOpen(!window.matchMedia('(max-width: 1023px)').matches);
        setLeaving(false);
        document.documentElement.lang = locale;
        document.body.classList.toggle('is-admin', admin);
        document.body.classList.toggle('is-app', !admin && !home);
        document.body.classList.toggle('is-home', home);
        document.querySelector('main h1')?.setAttribute('tabindex', '-1');
        document.querySelector('main h1')?.focus({ preventScroll: true });
    }, [url, locale, admin, home]);

    useEffect(() => {
        const account = auth ? String(auth.id) : '';
        const versionKey = `lapor-account-version:${account}`;
        try {
            sessionStorage.setItem('lapor-active-account', account);
            if (auth) sessionStorage.setItem(versionKey, auth.profileVersion);
        } catch { /* Penyimpanan browser bersifat opsional. */ }
        const restore = event => {
            setLeaving(false);
            if (event.type === 'pageshow' && !event.persisted) return;
            try {
                const target = event.type === 'popstate' ? event.state?.page?.props?.auth : auth;
                const targetId = target ? String(target.id) : '';
                if (sessionStorage.getItem('lapor-active-account') !== targetId ||
                    (target && sessionStorage.getItem(`lapor-account-version:${targetId}`) !== target.profileVersion)) location.reload();
            } catch { /* Halaman tetap dapat digunakan. */ }
        };
        window.addEventListener('pageshow', restore);
        window.addEventListener('popstate', restore);
        return () => { window.removeEventListener('pageshow', restore); window.removeEventListener('popstate', restore); };
    }, [auth?.id, auth?.profileVersion]);

    useEffect(() => {
        if (!leaving) return;
        const timer = setTimeout(() => setLeaving(false), 8000);
        return () => clearTimeout(timer);
    }, [leaving]);

    function closeMenu(event) {
        if (event.key === 'Escape' && window.matchMedia('(max-width: 1023px)').matches) {
            setMenuOpen(false);
            document.querySelector('.menu-toggle')?.focus();
        }
    }

    function nativeNavigation(event) {
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('data-report-link') || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return;
        const target = new URL(link.href);
        if (target.origin === location.origin && (target.pathname !== location.pathname || target.search !== location.search)) setLeaving(true);
    }

    function accountLink() {
        return <ReportLink className="account-link" href={urls.settings} aria-label={t('Pengaturan akun')} title={t('Pengaturan akun')} aria-current={component === 'Settings/Edit' ? 'page' : undefined}>
            <span className="profile-avatar avatar-nav">{auth.avatarUrl ? <img src={auth.avatarUrl} alt=""/> : <span aria-hidden="true">{Array.from(auth.name)[0]?.toLocaleUpperCase(locale)}</span>}</span>
            <span className="account-name">{auth.name.length > 16 ? `${Array.from(auth.name).slice(0, 13).join('')}…` : auth.name}<small>{t('Pengaturan')}</small></span>
        </ReportLink>;
    }

    function logout(inSidebar = false) {
        return <form action={urls.logout} method="POST" className={`logout-form ${inSidebar ? 'admin-logout' : ''}`} onSubmit={event => {
            event.preventDefault();
            if (loggingOut) return;
            setLoggingOut(true);
            router.post(urls.logout, {}, { onFinish: () => setLoggingOut(false) });
        }}>
            <input type="hidden" name="_token" value={csrfToken}/>
            <button type="submit" disabled={loggingOut} className={inSidebar ? undefined : 'button button-ghost button-small'}>
                {inSidebar && <span className="admin-nav-icon"><Icon name="logout"/></span>}{t('Keluar')}
            </button>
        </form>;
    }

    const brand = <><span className="brand-mark" aria-hidden="true">ls<span>.</span></span><span>Lapor Sampah</span></>;
    const menu = <button className="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded={menuOpen} onClick={() => setMenuOpen(!menuOpen)}>{t('Menu')}</button>;
    const header = admin ? <header className="site-header admin-header">
        <div className="admin-header-inner">
            <div className="admin-header-title"><span>{t('RUANG PENGELOLA')}</span><strong>{t('Panel admin')}</strong></div>
            <div className="admin-header-actions"><ReportLink className="admin-public-link" href={urls.home}>{t('Buka situs')}</ReportLink>{accountLink()}{menu}</div>
        </div>
    </header> : <header className="site-header">
        <div className="container header-inner">
            <ReportLink className="brand" href={urls.home} aria-label={t('Lapor Sampah, Beranda')}>{brand}</ReportLink>{menu}
            <nav id="site-navigation" className="site-navigation" aria-label={t('Navigasi utama')} hidden={!menuOpen} onKeyDown={closeMenu}>
                <ReportLink href={urls.home} aria-current={home ? 'page' : undefined}>{t('Beranda')}</ReportLink>
                {worker ? <>
                    <ReportLink href={urls.workerTasks} aria-current={component.startsWith('Staff/') ? 'page' : undefined}>{t('Tugas saya')}</ReportLink>
                    <ReportLink href={urls.notices} aria-current={component === 'Notices/Index' ? 'page' : undefined} className="notice-nav">{t('Notifikasi')}{unreadNoticeCount > 0 && <span className="notice-count">{Math.min(unreadNoticeCount,99)}</span>}</ReportLink>
                    {accountLink()}{logout()}
                </> : auth ? <>
                    <ReportLink href={urls.reports} aria-current={component.startsWith('Reports/') && path !== '/laporan/buat' ? 'page' : undefined}>{t(auth.isAdmin ? 'Daftar laporan' : 'Laporan saya')}</ReportLink>
                    <ReportLink href={urls.pickups} aria-current={component.startsWith('Pickups/') && component !== 'Pickups/Staff' ? 'page' : undefined}>{t('Penjemputan')}</ReportLink>
                    <ReportLink href={urls.billing} aria-current={component.startsWith('Billing/') && component !== 'Billing/Tariffs' ? 'page' : undefined}>{t('Tagihan')}</ReportLink>
                    {auth.isAdmin && <ReportLink href={urls.admin}>{t('Admin')}</ReportLink>}
                    <ReportLink href={urls.createReport} className="button button-lime nav-create" aria-current={path === '/laporan/buat' ? 'page' : undefined}>{t('Buat laporan')}</ReportLink>
                    <ReportLink href={urls.notices} aria-current={component === 'Notices/Index' ? 'page' : undefined} className="notice-nav">{t('Notifikasi')}{unreadNoticeCount > 0 && <span className="notice-count">{Math.min(unreadNoticeCount,99)}{unreadNoticeCount > 99 ? '+' : ''}</span>}</ReportLink>{accountLink()}{logout()}
                </> : <><ReportLink href={urls.login}>{t('Masuk')}</ReportLink><ReportLink className="button button-lime" href={urls.register}>{t('Daftar akun')}</ReportLink></>}
            </nav>
        </div>
    </header>;
    const main = <>
        {header}
        <main id="konten" tabIndex="-1" className="page-enter">
            {flash?.success && <div className="container flash-container"><p className="notice notice-success" role="status">{flash.success}</p></div>}
            {children}
        </main>
        {admin ? <footer className="admin-footer"><span>Lapor Sampah</span><span>{t('Ruang pengelola')}</span></footer> :
            <footer className="site-footer"><div className="container footer-inner">
                <ReportLink href={urls.home} className="footer-brand">Lapor Sampah<span>.</span></ReportLink><p>{t('Lingkungan yang bersih dimulai dari kepedulian kita.')}</p><ReportLink href={worker ? urls.workerTasks : urls.createReport}>{t(worker ? 'Tugas saya' : 'Laporkan sampah')}</ReportLink>
            </div></footer>}
    </>;

    return <div className={`react-workspace ${leaving ? 'is-navigating' : ''}`} onClickCapture={nativeNavigation}>
        <div className="navigation-progress" aria-hidden="true"><span/></div>
        <a href="#konten" className="skip-link">{t('Langsung ke isi halaman')}</a>
        {admin ? <div className="admin-workspace" data-admin-workspace>
            <aside className="admin-sidebar" aria-label={t('Panel admin')} hidden={!menuOpen}>
                <ReportLink className="brand admin-brand" href={urls.admin}>{brand}</ReportLink>
                <p className="admin-nav-caption">{t('PENGELOLAAN')}</p>
                <nav id="site-navigation" className="admin-navigation" aria-label={t('Navigasi admin')} onKeyDown={closeMenu}>
                    <ReportLink href={urls.admin} aria-current={component === 'Admin/Dashboard' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="grid"/></span>{t('Dashboard admin')}</ReportLink>
                    <ReportLink href={urls.reports} aria-current={reportList && !selectedStatus ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="list"/></span>{t('Semua laporan')}</ReportLink>
                    {statuses.map((status, index) => <ReportLink key={status} className="admin-status-link" href={`${urls.reports}?${new URLSearchParams({ status })}`} aria-current={reportList && selectedStatus === status ? 'page' : undefined}>
                        <span className={`admin-status-dot dot-${index}`} aria-hidden="true"/>{t(status)}
                    </ReportLink>)}
                    <div className="admin-nav-divider"/>
                    <ReportLink href={urls.notices} aria-current={component === 'Notices/Index' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="list"/></span>{t('Notifikasi')} {unreadNoticeCount > 0 && <span className="notice-count">{Math.min(unreadNoticeCount,99)}</span>}</ReportLink>
                    <ReportLink href={urls.tariffs} aria-current={component === 'Billing/Tariffs' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="settings"/></span>{t('Pengaturan tarif')}</ReportLink>
                    <ReportLink href={urls.staff} aria-current={component === 'Pickups/Staff' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="users"/></span>{t('Petugas penjemputan')}</ReportLink>
                    <ReportLink href={urls.pickups} aria-current={component.startsWith('Pickups/') && component !== 'Pickups/Staff' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="list"/></span>{t('Kelola penjemputan')}</ReportLink>
                    <ReportLink href={urls.billing} aria-current={component.startsWith('Billing/') && component !== 'Billing/Tariffs' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="receipt"/></span>{t('Kelola tagihan')}</ReportLink>
                    <ReportLink href={urls.createReport} aria-current={path === '/laporan/buat' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="plus"/></span>{t('Buat laporan')}</ReportLink>
                    <ReportLink href={urls.settings} aria-current={component === 'Settings/Edit' ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="settings"/></span>{t('Pengaturan akun')}</ReportLink>
                    {logout(true)}
                </nav>
                <div className="admin-sidebar-note"><Icon/><div><strong>{t('Ruang pengelola')}</strong><p>{t('Kelola laporan untuk lingkungan yang lebih baik.')}</p></div></div>
            </aside>
            <div className="admin-main">{main}</div>
        </div> : main}
    </div>;
}

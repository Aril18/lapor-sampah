import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { useTranslations } from '../hooks/useTranslations';
import Icon from '../Components/Icon';
import ReportLink from '../Components/ReportLink';

const statuses = ['Baru', 'Ditangani', 'Selesai'];

export default function AppLayout({ children }) {
    const { props, url } = usePage();
    const { auth, urls, locale, csrfToken, flash } = props;
    const t = useTranslations();
    const [menuOpen, setMenuOpen] = useState(() => !window.matchMedia('(max-width: 1023px)').matches);
    const [leaving, setLeaving] = useState(false);
    const admin = auth.isAdmin;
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
        document.body.classList.toggle('is-app', !admin);
    }, [url, locale, admin]);

    useEffect(() => {
        const account = String(auth.id);
        const versionKey = `lapor-account-version:${account}`;
        try {
            sessionStorage.setItem('lapor-active-account', account);
            sessionStorage.setItem(versionKey, auth.profileVersion);
        } catch { /* Penyimpanan browser bersifat opsional. */ }
        const restore = event => {
            setLeaving(false);
            if (event.type === 'pageshow' && !event.persisted) return;
            try {
                if (sessionStorage.getItem('lapor-active-account') !== account ||
                    sessionStorage.getItem(versionKey) !== auth.profileVersion) location.reload();
            } catch { /* Halaman tetap dapat digunakan. */ }
        };
        window.addEventListener('pageshow', restore);
        window.addEventListener('popstate', restore);
        return () => { window.removeEventListener('pageshow', restore); window.removeEventListener('popstate', restore); };
    }, [auth.id, auth.profileVersion]);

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
        return <ReportLink className="account-link" href={urls.settings} aria-label={t('Pengaturan akun')} title={t('Pengaturan akun')}>
            <span className="profile-avatar avatar-nav">{auth.avatarUrl ? <img src={auth.avatarUrl} alt=""/> : <span aria-hidden="true">{Array.from(auth.name)[0]?.toLocaleUpperCase(locale)}</span>}</span>
            <span className="account-name">{auth.name.length > 16 ? `${Array.from(auth.name).slice(0, 13).join('')}…` : auth.name}<small>{t('Pengaturan')}</small></span>
        </ReportLink>;
    }

    function logout(inSidebar = false) {
        // POST biasa karena tujuan setelah keluar masih merupakan halaman Blade.
        return <form action={urls.logout} method="POST" className={`logout-form ${inSidebar ? 'admin-logout' : ''}`} onSubmit={() => setLeaving(true)}>
            <input type="hidden" name="_token" value={csrfToken}/>
            <button type="submit" className={inSidebar ? undefined : 'button button-ghost button-small'}>
                {inSidebar && <span className="admin-nav-icon"><Icon name="logout"/></span>}{t('Keluar')}
            </button>
        </form>;
    }

    const brand = <><span className="brand-mark" aria-hidden="true">ls<span>.</span></span><span>Lapor Sampah</span></>;
    const menu = <button className="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded={menuOpen} onClick={() => setMenuOpen(!menuOpen)}>{t('Menu')}</button>;
    const header = admin ? <header className="site-header admin-header">
        <div className="admin-header-inner">
            <div className="admin-header-title"><span>{t('RUANG PENGELOLA')}</span><strong>{t('Panel admin')}</strong></div>
            <div className="admin-header-actions"><a className="admin-public-link" href={urls.home}>{t('Buka situs')}</a>{accountLink()}{menu}</div>
        </div>
    </header> : <header className="site-header">
        <div className="container header-inner">
            <a className="brand" href={urls.home} aria-label={t('Lapor Sampah, Beranda')}>{brand}</a>{menu}
            <nav id="site-navigation" className="site-navigation" aria-label={t('Navigasi utama')} hidden={!menuOpen} onKeyDown={closeMenu}>
                <a href={urls.home}>{t('Beranda')}</a>
                <ReportLink href={urls.reports} aria-current="page">{t('Laporan saya')}</ReportLink>
                <ReportLink href={urls.createReport} className="button button-lime nav-create">{t('Buat laporan')}</ReportLink>
                {accountLink()}{logout()}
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
                <a href={urls.home} className="footer-brand">Lapor Sampah<span>.</span></a><p>{t('Lingkungan yang bersih dimulai dari kepedulian kita.')}</p><ReportLink href={urls.createReport}>{t('Laporkan sampah')}</ReportLink>
            </div></footer>}
    </>;

    return <div className={`react-workspace ${leaving ? 'is-navigating' : ''}`} onClickCapture={nativeNavigation}>
        <div className="navigation-progress" aria-hidden="true"><span/></div>
        <a href="#konten" className="skip-link">{t('Langsung ke isi halaman')}</a>
        {admin ? <div className="admin-workspace" data-admin-workspace>
            <aside className="admin-sidebar" aria-label={t('Panel admin')} hidden={!menuOpen}>
                <a className="brand admin-brand" href={urls.admin}>{brand}</a>
                <p className="admin-nav-caption">{t('PENGELOLAAN')}</p>
                <nav id="site-navigation" className="admin-navigation" aria-label={t('Navigasi admin')} onKeyDown={closeMenu}>
                    <a href={urls.admin}><span className="admin-nav-icon"><Icon name="grid"/></span>{t('Dashboard admin')}</a>
                    <ReportLink href={urls.reports} aria-current={!selectedStatus ? 'page' : undefined}><span className="admin-nav-icon"><Icon name="list"/></span>{t('Semua laporan')}</ReportLink>
                    {statuses.map((status, index) => <ReportLink key={status} className="admin-status-link" href={`${urls.reports}?${new URLSearchParams({ status })}`} aria-current={selectedStatus === status ? 'page' : undefined}>
                        <span className={`admin-status-dot dot-${index}`} aria-hidden="true"/>{t(status)}
                    </ReportLink>)}
                    <div className="admin-nav-divider"/>
                    <ReportLink href={urls.createReport}><span className="admin-nav-icon"><Icon name="plus"/></span>{t('Buat laporan')}</ReportLink>
                    <ReportLink href={urls.settings}><span className="admin-nav-icon"><Icon name="settings"/></span>{t('Pengaturan akun')}</ReportLink>
                    {logout(true)}
                </nav>
                <div className="admin-sidebar-note"><Icon/><div><strong>{t('Ruang pengelola')}</strong><p>{t('Kelola laporan untuk lingkungan yang lebih baik.')}</p></div></div>
            </aside>
            <div className="admin-main">{main}</div>
        </div> : main}
    </div>;
}

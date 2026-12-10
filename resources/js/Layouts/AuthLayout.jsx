import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { useTranslations } from '../hooks/useTranslations';
import Icon from '../Components/Icon';

export default function AuthLayout({ children }) {
    const { props, component } = usePage();
    const { urls, locale } = props;
    const t = useTranslations();
    const [menuOpen, setMenuOpen] = useState(() => !window.matchMedia('(max-width: 1023px)').matches);
    const [leaving, setLeaving] = useState(false);
    const login = component === 'Auth/Login';

    useEffect(() => {
        const media = window.matchMedia('(max-width: 1023px)');
        const resetMenu = () => setMenuOpen(!media.matches);
        media.addEventListener('change', resetMenu);
        const remove = router.on('navigate', resetMenu);
        return () => { media.removeEventListener('change', resetMenu); remove(); };
    }, []);

    useEffect(() => {
        document.documentElement.lang = locale;
        document.getElementById('auth-title')?.focus({ preventScroll: true });
    }, [component, locale]);

    useEffect(() => {
        try { sessionStorage.setItem('lapor-active-account', ''); } catch { /* Browser storage is optional. */ }
        const restore = event => {
            setLeaving(false);
            if (!event.persisted) return;
            try { if (sessionStorage.getItem('lapor-active-account')) location.reload(); } catch { /* Keep the page usable. */ }
        };
        window.addEventListener('pageshow', restore);
        return () => window.removeEventListener('pageshow', restore);
    }, []);

    return <div className={`react-auth-root ${leaving ? 'is-navigating' : ''}`}>
        <div className="navigation-progress" aria-hidden="true"><span/></div>
        <a href="#konten" className="skip-link">{t('Langsung ke isi halaman')}</a>
        <header className="site-header">
            <div className="container header-inner">
                <a className="brand" href={urls.home} aria-label={t('Lapor Sampah, Beranda')} onClick={() => setLeaving(true)}>
                    <span className="brand-mark" aria-hidden="true">ls<span>.</span></span><span>Lapor Sampah</span>
                </a>
                <button className="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded={menuOpen} onClick={() => setMenuOpen(!menuOpen)}>{t('Menu')}</button>
                <nav id="site-navigation" className="site-navigation" aria-label={t('Navigasi utama')} hidden={!menuOpen} onKeyDown={event => {
                    if (event.key === 'Escape' && window.matchMedia('(max-width: 1023px)').matches) {
                        setMenuOpen(false);
                        document.querySelector('.menu-toggle')?.focus();
                    }
                }}>
                    <a href={urls.home} onClick={() => setLeaving(true)}>{t('Beranda')}</a>
                    <Link href={urls.login} aria-current={login ? 'page' : undefined}>{t('Masuk')}</Link>
                    <Link href={urls.register} className="button button-lime" aria-current={!login ? 'page' : undefined}>{t('Daftar akun')}</Link>
                </nav>
            </div>
        </header>
        <main id="konten" tabIndex="-1" className="page-enter">
            <div className="container app-page">
                <div className="auth-layout react-auth-layout">
                    <aside className="auth-intro">
                        <p className="eyebrow light"><Icon/>{t('SATU AKUN UNTUK IKUT PEDULI')}</p>
                        <h1>{t('Langkah kecilmu.')}<br/>{t('Lingkungan yang')}<br/><em>{t('lebih baik.')}</em></h1>
                        <p>{t('Simpan laporanmu dalam satu akun dan ikuti perkembangannya dari Baru sampai Selesai.')}</p>
                        <img src={urls.banjarImage} alt={t('Ilustrasi warga membersihkan lingkungan banjar Bali')} width="1774" height="887"/>
                    </aside>
                    <section key={component} className="auth-panel react-auth-panel" aria-labelledby="auth-title">{children}</section>
                </div>
            </div>
        </main>
        <footer className="site-footer">
            <div className="container footer-inner"><a href={urls.home} className="footer-brand">Lapor Sampah<span>.</span></a><p>{t('Lingkungan yang bersih dimulai dari kepedulian kita.')}</p><Link href={urls.login}>{t('Masuk ke akun')}</Link></div>
        </footer>
    </div>;
}

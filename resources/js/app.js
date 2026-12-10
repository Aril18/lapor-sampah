import './bootstrap';
import { t } from './i18n';
import './pengaturan';
import './navigasi';
import './foto-laporan';

if (document.querySelector('[data-map-picker], [data-report-map]')) {
    import('./peta').catch(() => {
        for (const feedback of document.querySelectorAll('[data-map-feedback]')) {
            feedback.textContent = t('Peta belum bisa dimuat. Koordinat dan alamat tetap dapat digunakan untuk menjelaskan lokasi.');
        }
    });
}

// Menu tetap bisa diakses saat JavaScript dinonaktifkan.
document.documentElement.classList.add('js-enabled');

const menuButton = document.querySelector('[data-menu-toggle]');
const navigation = document.getElementById('site-navigation');
const narrowScreen = window.matchMedia('(max-width: 1023px)');

if (menuButton && navigation) {
    const resetMenu = () => {
        navigation.hidden = narrowScreen.matches;
        menuButton.setAttribute('aria-expanded', String(!navigation.hidden));
    };

    menuButton.addEventListener('click', () => {
        navigation.hidden = !navigation.hidden;
        menuButton.setAttribute('aria-expanded', String(!navigation.hidden));
    });

    navigation.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && narrowScreen.matches) {
            resetMenu();
            menuButton.focus();
        }
    });

    narrowScreen.addEventListener('change', resetMenu);
    resetMenu();
}

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const revealElements = document.querySelectorAll('[data-reveal]');

if (!reducedMotion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        }
    }, { threshold: 0.08 });

    revealElements.forEach((element, index) => {
        element.classList.add('will-reveal');
        element.style.transitionDelay = `${(index % 3) * 80}ms`;
        observer.observe(element);
    });

    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) {
            observer.disconnect();
            revealElements.forEach((element) => element.classList.remove('will-reveal'));
        }
    });
}

for (const button of document.querySelectorAll('[data-dialog-open]')) {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.dialogOpen)?.showModal();
    });
}

for (const button of document.querySelectorAll('[data-dialog-close]')) {
    button.addEventListener('click', () => button.closest('dialog').close());
}

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.textContent = t(showPassword ? 'Sembunyikan' : 'Tampilkan');
        button.setAttribute('aria-pressed', String(showPassword));
    });
}

// Hindari pengiriman ganda dan pulihkan tombol saat kembali lewat browser.
for (const form of document.querySelectorAll('[data-prevent-double]')) {
    const buttons = [...form.elements]
        .filter(element => element.matches('button[type="submit"]'))
        .map(button => ({ button, html: button.innerHTML, disabled: button.disabled }));

    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        for (const { button } of buttons) {
            button.disabled = true;
            if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
        }
    });

    window.addEventListener('pageshow', () => {
        for (const { button, html, disabled } of buttons) {
            button.disabled = disabled;
            button.innerHTML = html;
        }
    });
}

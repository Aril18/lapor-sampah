import './bootstrap';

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
        button.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
        button.setAttribute('aria-pressed', String(showPassword));
    });
}

// Hindari pengiriman ganda dan pulihkan tombol saat kembali lewat browser.
for (const form of document.querySelectorAll('[data-prevent-double]')) {
    const button = form.querySelector('button[type="submit"]');
    const originalText = button.textContent;

    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        button.disabled = true;
        button.textContent = button.dataset.loadingText || originalText;
    });

    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = originalText;
    });
}

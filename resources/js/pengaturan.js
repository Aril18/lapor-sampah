import { t } from './i18n';

const settings = document.querySelector('[data-settings-page]');

if (settings) {
    const tabs = [...settings.querySelectorAll('[data-settings-tab]')];
    const panels = tabs.map(tab => document.getElementById(tab.dataset.settingsTab));
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    settings.querySelector('[data-settings-tabs]').setAttribute('role', 'tablist');

    const selectTab = (id, animate = true) => {
        if (!tabs.some(tab => tab.dataset.settingsTab === id)) return;
        tabs.forEach((tab, index) => {
            const selected = tab.dataset.settingsTab === id;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panels[index].id);
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[index].setAttribute('role', 'tabpanel');
            panels[index].setAttribute('aria-labelledby', tab.id);
            panels[index].hidden = !selected;
            panels[index].getAnimations().forEach(animation => animation.cancel());
            if (selected && animate && !motion.matches && panels[index].animate) {
                panels[index].animate([
                    { opacity: 0, transform: 'translateY(10px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ], { duration: 280, easing: 'cubic-bezier(.2,.7,.3,1)' });
            }
        });
        settings.querySelector('[data-profile-action]').hidden = id !== 'profil';
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', event => {
            event.preventDefault();
            selectTab(tab.dataset.settingsTab);
            history.replaceState(null, '', tab.hash);
        });
        tab.addEventListener('keydown', event => {
            let next;
            if (['ArrowRight', 'ArrowDown'].includes(event.key)) next = (index + 1) % tabs.length;
            if (['ArrowLeft', 'ArrowUp'].includes(event.key)) next = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next === undefined) return;
            event.preventDefault();
            tabs[next].click();
            tabs[next].focus();
        });
    });
    const initialTab = tabs.some(tab => tab.hash === location.hash)
        ? location.hash.slice(1) : settings.dataset.activeTab;
    selectTab(initialTab, false);
    window.addEventListener('hashchange', () => selectTab(location.hash.slice(1)));
    motion.addEventListener('change', () => {
        if (motion.matches) panels.forEach(panel => panel.getAnimations().forEach(animation => animation.cancel()));
    });
}

for (const form of document.querySelectorAll('[data-profile-form]')) {
    const fileInput = form.querySelector('[name="avatar"]');
    const removePhoto = form.querySelector('[name="remove_avatar"]');
    const preview = form.querySelector('[data-avatar-preview]');
    const fallback = form.querySelector('[data-avatar-fallback]');
    const selectedFile = form.querySelector('[data-selected-file]');
    const avatarError = form.querySelector('[data-avatar-error]');
    const state = document.querySelector('[data-profile-state]');
    let previewUrl = null;
    const initial = ['name', 'email', 'bio'].map(name => ({ input: form.elements[name], value: form.elements[name].value }));

    const updateDirtyState = () => {
        const dirty = form.dataset.profileDirty === 'true' || fileInput.files.length > 0 || !!removePhoto?.checked
            || initial.some(({ input, value }) => input.value !== value);
        state.textContent = t(dirty ? 'Perubahan belum disimpan' : 'Profil tersimpan');
        state.classList.toggle('has-changes', dirty);
        form.dataset.dirty = String(dirty);
    };

    const updatePreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        const file = fileInput.files[0];
        let error = '';
        if (file && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) error = t('Gunakan foto JPG, PNG, atau WebP.');
        else if (file?.size > 2 * 1024 * 1024) error = t('Foto maksimal 2 MB.');
        fileInput.setCustomValidity(error);
        avatarError.textContent = error;
        avatarError.hidden = !error;
        if (file && !error) previewUrl = URL.createObjectURL(file);
        const source = removePhoto?.checked ? '' : (previewUrl || preview.dataset.originalSrc);
        if (source) preview.src = source;
        else preview.removeAttribute('src');
        preview.hidden = !source;
        fallback.hidden = !!source;
        selectedFile.textContent = file ? t('Foto dipilih: :filename', { filename: file.name }) : '';
        updateDirtyState();
    };

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length && removePhoto) removePhoto.checked = false;
        updatePreview();
    });
    removePhoto?.addEventListener('change', () => {
        if (removePhoto.checked) fileInput.value = '';
        updatePreview();
    });

    const email = form.querySelector('[name="email"]');
    const password = form.querySelector('[name="current_password"]');
    const requirePassword = () => {
        const changed = email.value.trim().toLowerCase() !== email.dataset.currentEmail.toLowerCase();
        password.required = changed;
        password.disabled = !changed;
        form.querySelector('[data-email-password]').hidden = !changed;
    };
    email.addEventListener('input', requirePassword);
    form.addEventListener('input', updateDirtyState);
    requirePassword();
    updatePreview();
}

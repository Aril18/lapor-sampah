import { t } from './i18n';

for (const picker of document.querySelectorAll('[data-report-photo-picker]')) {
    const input = picker.querySelector('[name="foto"]');
    const remove = picker.querySelector('[name="remove_photo"]');
    const preview = picker.querySelector('[data-evidence-preview]');
    const image = picker.querySelector('[data-evidence-image]');
    const placeholder = picker.querySelector('[data-evidence-placeholder]');
    const error = picker.querySelector('[data-evidence-error]');
    const filename = picker.querySelector('[data-evidence-filename]');
    let objectUrl;

    const update = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        const file = input.files[0];
        let message = '';
        if (file && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) message = t('Gunakan foto JPG, PNG, atau WebP.');
        else if (file?.size > 2 * 1024 * 1024) message = t('Foto maksimal 2 MB.');
        input.setCustomValidity(message);
        error.textContent = message;
        error.hidden = !message;
        if (file && !message) objectUrl = URL.createObjectURL(file);
        const source = remove?.checked ? '' : (objectUrl || image.dataset.originalSrc);
        if (source) image.src = source;
        else image.removeAttribute('src');
        preview.hidden = !source;
        placeholder.hidden = !!source;
        filename.textContent = file ? t('Foto dipilih: :filename', { filename: file.name }) : '';
    };

    input.addEventListener('change', () => {
        if (input.files.length && remove) remove.checked = false;
        update();
    });
    remove?.addEventListener('change', () => {
        if (remove.checked) input.value = '';
        update();
    });
    update();
}

import { useEffect, useRef, useState } from 'react';
import Icon from './Icon';
import { useTranslations } from '../hooks/useTranslations';

export default function PhotoPicker({ form, profile = false, originalUrl = null, required = false, label = 'Foto bukti sampah', saveHint = 'Foto disimpan bersama laporan.' }) {
    const t = useTranslations();
    const name = profile ? 'avatar' : 'foto';
    const removeName = profile ? 'remove_avatar' : 'remove_photo';
    const file = form.data[name];
    const removed = form.data[removeName];
    const [preview, setPreview] = useState(null);
    const input = useRef(null);
    useEffect(() => {
        if (!file) { setPreview(null); if (input.current) input.current.value = ''; return; }
        const objectUrl = URL.createObjectURL(file);
        setPreview(objectUrl);
        return () => URL.revokeObjectURL(objectUrl);
    }, [file]);
    const source = removed ? null : (preview || originalUrl);
    const choose = event => {
        const selected = event.target.files[0] ?? null;
        let error = '';
        if (selected && !['image/jpeg', 'image/png', 'image/webp'].includes(selected.type)) error = t('Gunakan foto JPG, PNG, atau WebP.');
        else if (selected?.size > 2 * 1024 * 1024) error = t('Foto maksimal 2 MB.');
        event.target.setCustomValidity(error);
        form.setData(data => ({ ...data, [name]: error ? null : selected, [removeName]: false }));
        if (error) form.setError(name, error); else form.clearErrors(name);
    };
    return <div className={profile ? 'profile-photo-editor' : 'form-field report-photo-field'}>
        {!profile && <label htmlFor={name}>{t(label)} <span className="required-label">{t(required ? 'Wajib' : 'Opsional')}</span></label>}
        <div className={profile ? 'profile-avatar avatar-preview' : 'report-photo-upload'}>
            {profile ? (source ? <img src={source} alt={t('Pratinjau foto profil')}/> : <Icon name="users"/>) : source ? <div className="report-photo-preview"><img src={source} alt={t('Pratinjau foto bukti')}/></div> : <div className="report-photo-placeholder"><span className="settings-section-icon"><Icon name="camera"/></span><p>{t('Tambahkan foto agar kondisi sampah lebih jelas.')}</p></div>}
            {!profile && controls()}
        </div>
        {profile && controls()}
    </div>;

    function controls() {
        return <div className={profile ? 'profile-photo-controls' : 'report-photo-controls'}>
            {profile && <strong className="profile-photo-title">{t('Foto profil')}</strong>}
            <input ref={input} id={name} name={name} type="file" required={required && !source} className="visually-hidden" accept="image/jpeg,image/png,image/webp" onChange={choose} aria-invalid={!!form.errors[name]} aria-describedby={`${name}-hint`}/>
            <label htmlFor={name} className="button button-outline button-small"><Icon name="camera"/>{t(profile ? 'Pilih foto profil' : 'Pilih foto sampah')}</label>
            <p id={`${name}-hint`} className="field-hint">{t('JPG, PNG, atau WebP. Maksimal 2 MB.')}</p>
            <p className="field-hint">{t(profile ? 'Pilih foto lalu tekan Simpan profil untuk menerapkannya.' : saveHint)}</p>
            {file && <p className="field-hint selected-photo" role="status">{t('Foto dipilih: :filename', { filename: file.name })}</p>}
            {form.errors[name] && <p className="field-error" role="alert">{form.errors[name]}</p>}
            {originalUrl && <label className="checkbox-field"><input type="checkbox" name={removeName} checked={removed} onChange={event => {
                input.current?.setCustomValidity('');
                form.clearErrors(name);
                form.setData(data => ({ ...data, [removeName]: event.target.checked, [name]: null }));
            }}/>{t(profile ? 'Hapus foto saat disimpan' : 'Hapus foto bukti')}</label>}
        </div>;
    }
}

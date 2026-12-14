import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import PhotoPicker from '../../Components/PhotoPicker';
import PasswordField from '../../Components/PasswordField';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Edit({ profile, languages, reportCount, activeTab }) {
    const { auth, urls } = usePage().props;
    const t = useTranslations();
    const [tab, setTab] = useState(() => ['#profil', '#bahasa'].includes(location.hash) ? location.hash.slice(1) : activeTab);
    const defaults = value => ({ name: value.name, email: value.email, bio: value.bio ?? '', avatar: null, remove_avatar: false, current_password: '' });
    const form = useForm(defaults(profile));
    const language = useForm({ locale: profile.locale });
    const emailChanged = form.data.email.trim().toLowerCase() !== profile.email.toLowerCase();
    const saveProfile = event => {
        event.preventDefault();
        if (form.processing) return;
        form.transform(data => ({ ...data, _method: 'patch', current_password: emailChanged ? data.current_password : '' }));
        form.post(urls.saveProfile, {
            forceFormData: true, preserveScroll: true, errorBag: 'profile',
            onSuccess: page => { const saved = defaults(page.props.profile); form.setDefaults(saved); form.setData(saved); },
            onFinish: () => form.setData(data => ({ ...data, current_password: '' })),
        });
    };
    const chooseTab = (value, focus = false) => {
        setTab(value);
        history.replaceState(history.state, '', `#${value}`);
        if (focus) document.getElementById(value === 'profil' ? 'profile-tab' : 'language-tab')?.focus();
    };
    const tabKeys = event => {
        if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) {
            event.preventDefault();
            const focusedTab = event.target.id === 'profile-tab' ? 'profil' : 'bahasa';
            chooseTab(event.key === 'Home' ? 'profil' : event.key === 'End' ? 'bahasa' : focusedTab === 'profil' ? 'bahasa' : 'profil', true);
        }
    };
    return <>
        <Head title={t('Pengaturan akun')}/>
        <div className="container app-page account-settings" data-react-settings>
            <div className="page-heading feature-heading"><div className="feature-title-group"><span className="feature-heading-icon"><Icon name="settings"/></span><div><p className="eyebrow">{t('RUANG PRIBADIMU')}</p><h1>{t('Pengaturan akun')}</h1><p>{t('Kelola identitas profil dan bahasa yang nyaman untukmu.')}</p></div></div>
                <div className="feature-heading-actions" hidden={tab !== 'profil'}><span className={`save-state ${form.isDirty ? 'has-changes' : ''}`} role="status">{t(form.isDirty ? 'Perubahan belum disimpan' : 'Profil tersimpan')}</span><button form="profile-form" className="button button-forest" disabled={form.processing}><Icon name="check"/>{t(form.processing ? 'Menyimpan profil...' : 'Simpan profil')}</button></div>
            </div>
            <div className="settings-grid">
                <aside className="profile-summary"><div className="profile-cover" aria-hidden="true"><Icon/></div><div className="profile-summary-content"><div className="profile-avatar avatar-large">{profile.avatarUrl ? <img src={profile.avatarUrl} alt={t('Foto profil :name', { name: profile.name })}/> : <span aria-hidden="true">{Array.from(profile.name)[0]?.toUpperCase()}</span>}</div><h2>{profile.name}</h2><p className="profile-email">{profile.email}</p><span className="profile-role">{t(auth.isAdmin ? 'Admin' : auth.isStaff ? 'Petugas' : 'Pengguna')}</span>{profile.bio && <p className="profile-bio">{profile.bio}</p>}
                    <dl className="profile-meta"><div><dt><Icon name="clock"/>{t('Bergabung')}</dt><dd>{profile.joinedLabel}</dd></div><div><dt><Icon name="report"/>{t('Laporan yang kamu kirim')}</dt><dd>{reportCount}</dd></div></dl>
                    <nav className="settings-links" role="tablist" aria-label={t('Bagian pengaturan')} onKeyDown={tabKeys}>{[['profil', 'profile-tab', 'users', 'Profil saya'], ['bahasa', 'language-tab', 'globe', 'Bahasa tampilan']].map(([value, id, icon, label]) => <a key={value} id={id} href={`#${value}`} role="tab" aria-selected={tab === value} aria-controls={value} tabIndex={tab === value ? 0 : -1} onClick={event => { event.preventDefault(); chooseTab(value); }}><Icon name={icon}/><span>{t(label)}</span></a>)}</nav>
                </div></aside>
                <div className="settings-sections">
                    <section id="profil" className="form-panel settings-panel" role="tabpanel" aria-labelledby="profile-tab" hidden={tab !== 'profil'}>
                        <div className="form-panel-heading settings-panel-heading"><span className="settings-section-icon"><Icon name="users"/></span><div><h2>{t('Profil saya')}</h2><p>{t('Lengkapi nama, foto, dan cerita singkat tentang dirimu.')}</p></div></div>
                        <FormErrors errors={form.errors}/>
                        <form id="profile-form" onSubmit={saveProfile} encType="multipart/form-data" aria-busy={form.processing}>
                            <PhotoPicker form={form} profile originalUrl={profile.avatarUrl}/>
                            <div className="profile-input-grid">{['name', 'email'].map(name => <div className="form-field" key={name}><label htmlFor={name}>{t(name === 'name' ? 'Nama' : 'Email')}</label><input id={name} name={name} type={name === 'email' ? 'email' : 'text'} required maxLength="255" autoComplete={name} value={form.data[name]} onChange={event => form.setData(name, event.target.value)} aria-invalid={!!form.errors[name]}/>{form.errors[name] && <p className="field-error">{form.errors[name]}</p>}</div>)}</div>
                            {emailChanged && <div className="password-confirmation"><PasswordField id="current_password" label="Password saat ini" value={form.data.current_password} onChange={event => form.setData('current_password', event.target.value)} error={form.errors.current_password} hint={t('Perlu diisi saat mengganti alamat email.')}/></div>}
                            <div className="form-field"><label htmlFor="bio">{t('Tentang saya')} <span className="required-label">{t('Opsional')}</span></label><textarea id="bio" name="bio" rows="4" maxLength="500" value={form.data.bio} onChange={event => form.setData('bio', event.target.value)}/><p className="field-hint">{t('Maksimal 500 karakter.')}</p>{form.errors.bio && <p className="field-error">{form.errors.bio}</p>}</div>
                            <div className="form-actions profile-form-footer"><p><Icon name="check"/>{t('Perubahan diterapkan setelah disimpan.')}</p><button className="button button-forest" disabled={form.processing}>{t(form.processing ? 'Menyimpan profil...' : 'Simpan profil')}</button></div>
                        </form>
                    </section>
                    <section id="bahasa" className="form-panel settings-panel" role="tabpanel" aria-labelledby="language-tab" hidden={tab !== 'bahasa'}><div className="form-panel-heading settings-panel-heading"><span className="settings-section-icon"><Icon name="globe"/></span><div><h2>{t('Bahasa tampilan')}</h2><p>{t('Pilihan ini disimpan untuk akunmu dan digunakan saat masuk kembali.')}</p></div></div>
                        <FormErrors errors={language.errors}/>
                        <form onSubmit={event => { event.preventDefault(); if (!language.processing) language.patch(urls.saveLanguage, { errorBag: 'preferences', preserveScroll: true, onSuccess: () => chooseTab('bahasa') }); }} aria-busy={language.processing}>
                            <div className="language-introduction"><Icon name="globe"/><p>{t('Kelola identitas profil dan bahasa yang nyaman untukmu.')}</p></div>
                            <div className="form-field"><label htmlFor="locale">{t('Bahasa')}</label><select id="locale" name="locale" value={language.data.locale} onChange={event => language.setData('locale', event.target.value)}>{Object.entries(languages).map(([code, name]) => <option key={code} value={code} lang={code}>{name}</option>)}</select></div><div className="form-actions"><button className="button button-forest" disabled={language.processing}>{t(language.processing ? 'Menyimpan bahasa...' : 'Simpan bahasa')}<Icon name="check"/></button></div>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </>;
}
Edit.layout = page => <AppLayout>{page}</AppLayout>;

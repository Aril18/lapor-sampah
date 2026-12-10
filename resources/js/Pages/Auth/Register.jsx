import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import PasswordField from '../../Components/PasswordField';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Register() {
    const t = useTranslations();
    const { urls } = usePage().props;
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
    const submit = event => {
        event.preventDefault();
        if (form.processing) return;
        form.post(urls.registerStore, { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return <>
        <Head title={t('Daftar akun')}/>
        <p className="eyebrow">{t('MULAI DARI KEPEDULIANMU')}</p>
        <h2 id="auth-title" tabIndex="-1">{t('Buat akun pengguna.')}</h2>
        <p className="auth-description">{t('Daftar untuk mengirim dan memantau laporanmu sendiri.')}</p>
        <FormErrors errors={form.errors}/>
        <form method="POST" onSubmit={submit} aria-busy={form.processing} data-react-auth="register">
            <div className="form-field">
                <label htmlFor="name">{t('Nama')}</label>
                <input id="name" name="name" value={form.data.name} onChange={event => form.setData('name', event.target.value)} required maxLength="255" autoComplete="name" placeholder={t('Nama lengkap')} aria-invalid={!!form.errors.name} aria-describedby={form.errors.name ? 'name-error' : undefined}/>
                {form.errors.name && <p id="name-error" className="field-error">{form.errors.name}</p>}
            </div>
            <div className="form-field">
                <label htmlFor="email">{t('Email')}</label>
                <input id="email" name="email" type="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} required maxLength="255" autoComplete="email" placeholder="nama@email.com" aria-invalid={!!form.errors.email} aria-describedby={form.errors.email ? 'email-error' : undefined}/>
                {form.errors.email && <p id="email-error" className="field-error">{form.errors.email}</p>}
            </div>
            <PasswordField value={form.data.password} onChange={event => form.setData('password', event.target.value)} error={form.errors.password} autoComplete="new-password" minLength={8} hint={t('Gunakan minimal 8 karakter.')}/>
            <PasswordField id="password_confirmation" value={form.data.password_confirmation} onChange={event => form.setData('password_confirmation', event.target.value)} error={form.errors.password_confirmation} autoComplete="new-password" minLength={8}/>
            <button type="submit" className="button button-forest button-full auth-submit" disabled={form.processing}>{t(form.processing ? 'Membuat akun...' : 'Daftar dan mulai melapor')}<Icon name="arrow"/></button>
        </form>
        <p className="auth-switch">{t('Sudah punya akun?')} <Link href={urls.login}>{t('Masuk')}</Link></p>
    </>;
}

Register.layout = page => <AuthLayout>{page}</AuthLayout>;

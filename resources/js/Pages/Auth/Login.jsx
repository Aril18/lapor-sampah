import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import PasswordField from '../../Components/PasswordField';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Login() {
    const t = useTranslations();
    const { urls } = usePage().props;
    const form = useForm({ email: '', password: '', remember: false });
    const submit = event => {
        event.preventDefault();
        if (form.processing) return;
        form.post(urls.loginStore, { onFinish: () => form.reset('password') });
    };

    return <>
        <Head title={t('Masuk')}/>
        <p className="eyebrow">{t('SELAMAT DATANG KEMBALI')}</p>
        <h2 id="auth-title" tabIndex="-1">{t('Masuk ke akunmu.')}</h2>
        <p className="auth-description">{t('Gunakan email dan password untuk melanjutkan.')}</p>
        <FormErrors errors={form.errors}/>
        <form method="POST" onSubmit={submit} aria-busy={form.processing} data-react-auth="login">
            <div className="form-field">
                <label htmlFor="email">{t('Email')}</label>
                <input id="email" name="email" type="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} required maxLength="255" autoComplete="email" placeholder="nama@email.com" aria-invalid={!!form.errors.email} aria-describedby={form.errors.email ? 'email-error' : undefined}/>
                {form.errors.email && <p id="email-error" className="field-error">{form.errors.email}</p>}
            </div>
            <PasswordField value={form.data.password} onChange={event => form.setData('password', event.target.value)} error={form.errors.password}/>
            <label className="checkbox-field"><input type="checkbox" name="remember" checked={form.data.remember} onChange={event => form.setData('remember', event.target.checked)}/>{t('Ingat saya di perangkat ini')}</label>
            <button type="submit" className="button button-forest button-full" disabled={form.processing}>{t(form.processing ? 'Memeriksa akun...' : 'Masuk')}<Icon name="arrow"/></button>
        </form>
        <p className="auth-switch">{t('Belum punya akun?')} <Link href={urls.register}>{t('Daftar sebagai pengguna')}</Link></p>
    </>;
}

Login.layout = page => <AuthLayout>{page}</AuthLayout>;

import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import FormErrors from '../../Components/FormErrors';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Create({ recipients, today, currentPeriod, tariffs }) {
    const { urls } = usePage().props;
    const t = useTranslations();
    const form = useForm({ user_id: '', kind: 'monthly', period: currentPeriod, title: '', description: '', amount: tariffs.monthly_amount ?? '', due_date: today });
    const submit = event => { event.preventDefault(); if (!form.processing) form.post(urls.storeInvoice); };
    return <><Head title={t('Buat tagihan')}/><div className="container app-page billing-page"><nav className="breadcrumbs" aria-label={t('Jejak halaman')}><ReportLink href={urls.billing}>{t('Tagihan')}</ReportLink><span>/</span><span>{t('Buat tagihan')}</span></nav><div className="page-heading"><div><p className="eyebrow">{t('LAYANAN KEBERSIHAN')}</p><h1>{t('Buat tagihan')}</h1><p>{t('Tentukan penerima, layanan, nominal, dan jatuh tempo.')}</p></div></div>
        <section className="form-panel billing-editor"><FormErrors errors={form.errors}/>{!recipients.length && <p className="notice notice-error">{t('Belum ada akun pengguna. Minta warga mendaftar terlebih dahulu.')}</p>}<form onSubmit={submit} aria-busy={form.processing} data-billing-create>
            <div className="form-field"><label htmlFor="user_id">{t('Penerima tagihan')}</label><select id="user_id" required value={form.data.user_id} onChange={event => form.setData('user_id', event.target.value)}><option value="">{t('Pilih pengguna')}</option>{recipients.map(user => <option key={user.id} value={user.id}>{user.name} — {user.email}</option>)}</select></div>
            <div className="profile-input-grid"><div className="form-field"><label htmlFor="kind">{t('Jenis layanan')}</label><select id="kind" value={form.data.kind} onChange={event => form.setData('kind', event.target.value)}><option value="monthly">{t('Iuran bulanan')}</option><option value="pickup">{t('Penjemputan sampah')}</option></select></div>{form.data.kind === 'monthly' && <div className="form-field"><label htmlFor="period">{t('Periode iuran')}</label><input id="period" type="month" required value={form.data.period} onChange={event => form.setData('period', event.target.value)}/></div>}</div>
            {form.data.kind === 'monthly' && tariffs.monthly_amount != null && <button type="button" className="button button-outline button-small" onClick={() => form.setData('amount',tariffs.monthly_amount)}>{t('Gunakan tarif iuran')}</button>}
            <div className="form-field"><label htmlFor="title">{t('Judul tagihan')}</label><input id="title" required maxLength="255" value={form.data.title} onChange={event => form.setData('title', event.target.value)}/></div>
            <div className="profile-input-grid"><div className="form-field"><label htmlFor="amount">{t('Nominal (Rp)')}</label><input id="amount" type="number" min="1000" max="10000000" step="1" required value={form.data.amount} onChange={event => form.setData('amount', event.target.value)}/></div><div className="form-field"><label htmlFor="due_date">{t('Jatuh tempo')}</label><input id="due_date" type="date" required value={form.data.due_date} onChange={event => form.setData('due_date', event.target.value)}/></div></div>
            <div className="form-field"><label htmlFor="description">{t('Keterangan')}</label><textarea id="description" rows="4" maxLength="1000" value={form.data.description} onChange={event => form.setData('description', event.target.value)}/></div>
            <div className="form-actions"><ReportLink className="button button-outline" href={urls.billing}>{t('Batal')}</ReportLink><button className="button button-forest" disabled={form.processing || !recipients.length}><Icon name="check"/>{t(form.processing ? 'Menyimpan...' : 'Terbitkan tagihan')}</button></div>
        </form></section></div></>;
}
Create.layout = page => <AppLayout>{page}</AppLayout>;

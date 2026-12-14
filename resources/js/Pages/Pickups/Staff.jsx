import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import FormErrors from '../../Components/FormErrors';
import PasswordField from '../../Components/PasswordField';
import { useTranslations } from '../../hooks/useTranslations';

function StaffRow({ staff }) {
    const t = useTranslations();
    const form = useForm({active: !staff.active});
    const account = useForm({email:'',password:'',password_confirmation:''});
    const [open, setOpen] = useState(false);
    return <article className="staff-account-row"><div className="pickup-row"><div><h3>{staff.name}</h3><p>{t(staff.active ? 'Aktif' : 'Nonaktif')}</p><p>{staff.email ?? t('Belum memiliki akun login')}</p><FormErrors errors={form.errors}/></div><div className="button-group">{!staff.email && <button type="button" className="button button-forest button-small" aria-expanded={open} aria-controls={`staff-account-${staff.id}`} onClick={() => setOpen(!open)}>{t('Buat akun login')}</button>}<button className="button button-outline button-small" disabled={form.processing} onClick={() => {form.transform(() => ({active: !staff.active}));form.patch(staff.url);}}>{t(staff.active ? 'Nonaktifkan' : 'Aktifkan')}</button></div></div>
        {!staff.email && <form id={`staff-account-${staff.id}`} hidden={!open} data-staff-account onSubmit={event => {event.preventDefault();if (!account.processing) account.post(staff.accountUrl, {errorBag:`staff-${staff.id}`,onSuccess:()=>{account.reset();setOpen(false);},onFinish:()=>account.reset('password','password_confirmation')});}}><FormErrors errors={account.errors}/><div className="form-field"><label htmlFor={`staff-email-${staff.id}`}>{t('Email petugas')}</label><input id={`staff-email-${staff.id}`} type="email" required maxLength="255" value={account.data.email} onChange={event => account.setData('email',event.target.value)}/></div><PasswordField id={`staff-password-${staff.id}`} label="Password petugas" minLength={8} autoComplete="new-password" value={account.data.password} onChange={event => account.setData('password',event.target.value)}/><PasswordField id={`staff-confirm-${staff.id}`} label="Ulangi password petugas" minLength={8} autoComplete="new-password" value={account.data.password_confirmation} onChange={event => account.setData('password_confirmation',event.target.value)}/><button className="button button-forest" disabled={account.processing}>{t('Simpan akun petugas')}</button></form>}
    </article>;
}
export default function Staff({ staff }) {
    const t = useTranslations();const { urls } = usePage().props;const form = useForm({name: ''});
    return <><Head title={t('Petugas penjemputan')}/><div className="container app-page pickup-page"><div className="page-heading"><div><p className="eyebrow">{t('RUANG PENGELOLA')}</p><h1>{t('Petugas penjemputan')}</h1><p>{t('Tambahkan petugas, lalu buat akun login untuk mengakses tugas yang ditetapkan.')}</p></div></div><div className="pickup-detail-grid"><section className="form-panel"><h2>{t('Daftar petugas')}</h2>{staff.map(item => <StaffRow key={item.id} staff={item}/>)}{!staff.length && <p>{t('Belum ada petugas.')}</p>}</section><section className="form-panel"><h2>{t('Tambah petugas')}</h2><FormErrors errors={form.errors}/><form data-staff-create onSubmit={event => {event.preventDefault();if (!form.processing) form.post(urls.staff, {onSuccess: () => form.reset()});}}><div className="form-field"><label htmlFor="name">{t('Nama')}</label><input id="name" required maxLength="100" value={form.data.name} onChange={event => form.setData('name',event.target.value)}/></div><button className="button button-forest" disabled={form.processing}>{t('Tambah petugas')}</button></form></section></div></div></>;
}
Staff.layout = page => <AppLayout>{page}</AppLayout>;

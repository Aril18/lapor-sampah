import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import FormErrors from '../../Components/FormErrors';
import { useTranslations } from '../../hooks/useTranslations';

function StaffRow({ staff }) {
    const t = useTranslations();
    const form = useForm({active: !staff.active});
    return <article className="pickup-row"><div><h3>{staff.name}</h3><p>{t(staff.active ? 'Aktif' : 'Nonaktif')}</p><FormErrors errors={form.errors}/></div><button className="button button-outline" disabled={form.processing} onClick={() => {form.transform(() => ({active: !staff.active}));form.patch(staff.url);}}>{t(staff.active ? 'Nonaktifkan' : 'Aktifkan')}</button></article>;
}
export default function Staff({ staff }) {
    const t = useTranslations();const { urls } = usePage().props;const form = useForm({name: ''});
    return <><Head title={t('Petugas penjemputan')}/><div className="container app-page pickup-page"><div className="page-heading"><div><p className="eyebrow">{t('RUANG PENGELOLA')}</p><h1>{t('Petugas penjemputan')}</h1><p>{t('Daftar petugas untuk penjadwalan. Petugas tidak memiliki akun login tersendiri.')}</p></div></div><div className="pickup-detail-grid"><section className="form-panel"><h2>{t('Daftar petugas')}</h2>{staff.map(item => <StaffRow key={item.id} staff={item}/>)}{!staff.length && <p>{t('Belum ada petugas.')}</p>}</section><section className="form-panel"><h2>{t('Tambah petugas')}</h2><FormErrors errors={form.errors}/><form data-staff-create onSubmit={event => {event.preventDefault();if (!form.processing) form.post(urls.staff, {onSuccess: () => form.reset()});}}><div className="form-field"><label htmlFor="name">{t('Nama')}</label><input id="name" required maxLength="100" value={form.data.name} onChange={event => form.setData('name',event.target.value)}/></div><button className="button button-forest" disabled={form.processing}>{t('Tambah petugas')}</button></form></section></div></div></>;
}
Staff.layout = page => <AppLayout>{page}</AppLayout>;

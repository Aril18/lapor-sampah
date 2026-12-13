import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import FormErrors from '../../Components/FormErrors';
import { useTranslations } from '../../hooks/useTranslations';

export default function Tariffs({ tariffs }) {
    const t = useTranslations();const { urls } = usePage().props;
    const amounts = {monthly_amount:'Iuran bulanan',organic_amount:'Organik',recyclable_amount:'Daur ulang',mixed_amount:'Campuran',bulky_amount:'Sampah berukuran besar'};
    const form = useForm({...Object.fromEntries(Object.keys(amounts).map(key => [key,tariffs[key] ?? ''])),note:tariffs.note,version:tariffs.version});
    return <><Head title={t('Pengaturan tarif')}/><div className="container app-page pickup-page"><div className="page-heading"><div><p className="eyebrow">{t('RUANG PENGELOLA')}</p><h1>{t('Pengaturan tarif')}</h1><p>{t('Simpan tarif iuran dan acuan biaya penjemputan.')}</p></div></div><section className="form-panel billing-editor"><p className="notice notice-success">{t('Tarif penjemputan adalah acuan. Admin tetap meninjau jumlah sampah dan mengirim penawaran untuk disetujui warga.')}</p><FormErrors errors={form.errors}/><form data-tariffs onSubmit={event => {event.preventDefault();form.transform(data => ({...data,version:tariffs.version}));if (!form.processing) form.patch(urls.tariffs);}}>{Object.entries(amounts).map(([name,label]) => <div className="form-field" key={name}><label htmlFor={name}>{t(label)} (Rp)</label><input id={name} type="number" min="1000" max="10000000" step="1" value={form.data[name]} onChange={event => form.setData(name,event.target.value)}/></div>)}<p className="field-hint">{t('Kosongkan nominal jika tarif belum ditentukan. Tidak ada penagihan otomatis.')}</p><div className="form-field"><label htmlFor="note">{t('Catatan tarif')}</label><textarea id="note" maxLength="1000" rows="4" value={form.data.note} onChange={event => form.setData('note',event.target.value)}/></div><button className="button button-forest" disabled={form.processing}>{t('Simpan tarif')}</button></form></section></div></>;
}
Tariffs.layout = page => <AppLayout>{page}</AppLayout>;

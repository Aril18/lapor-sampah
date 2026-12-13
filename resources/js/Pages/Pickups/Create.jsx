import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import FormErrors from '../../Components/FormErrors';
import MapPicker from '../../Components/MapPicker';
import PhotoPicker from '../../Components/PhotoPicker';
import { useTranslations } from '../../hooks/useTranslations';
import { wasteLabels } from './labels';

export default function Create() {
    const t = useTranslations();
    const { urls } = usePage().props;
    const form = useForm({ waste_type: 'mixed', quantity: '', location: '', description: '', latitude: '', longitude: '', foto: null });
    return <><Head title={t('Ajukan penjemputan')}/><div className="container app-page pickup-page"><div className="page-heading"><div><p className="eyebrow">{t('LAYANAN KEBERSIHAN')}</p><h1>{t('Ajukan penjemputan')}</h1><p>{t('Admin menentukan biaya setelah meninjau pengajuanmu.')}</p></div></div>
        <section className="form-panel billing-editor"><FormErrors errors={form.errors}/><form data-pickup-create onSubmit={event => {event.preventDefault();if (!form.processing) form.post(urls.pickups, { forceFormData: true });}} aria-busy={form.processing}>
            <div className="form-field"><label htmlFor="waste_type">{t('Jenis sampah')}</label><select id="waste_type" value={form.data.waste_type} onChange={event => form.setData('waste_type',event.target.value)}>{Object.entries(wasteLabels).map(([key,label]) => <option key={key} value={key}>{t(label)}</option>)}</select></div>
            {[['quantity','Perkiraan jumlah','Contoh: 3 kantong ukuran besar'],['location','Lokasi','Alamat dan patokan penjemputan']].map(([name,label,placeholder]) => <div className="form-field" key={name}><label htmlFor={name}>{t(label)}</label><input id={name} required maxLength="255" placeholder={t(placeholder)} value={form.data[name]} onChange={event => form.setData(name,event.target.value)}/></div>)}
            <MapPicker form={form}/><div className="form-field"><label htmlFor="description">{t('Keterangan')}</label><textarea id="description" required rows="4" maxLength="3000" value={form.data.description} onChange={event => form.setData('description',event.target.value)}/></div><PhotoPicker form={form}/>
            <p className="field-hint">{t('Pengajuan belum menimbulkan tagihan. Biaya perlu kamu setujui terlebih dahulu.')}</p>{form.progress && <progress max="100" value={form.progress.percentage}/>}
            <div className="form-actions"><ReportLink href={urls.pickups} className="button button-outline">{t('Batal')}</ReportLink><button disabled={form.processing} className="button button-forest">{t(form.processing ? 'Menyimpan...' : 'Kirim pengajuan')}</button></div>
        </form></section></div></>;
}
Create.layout = page => <AppLayout>{page}</AppLayout>;

import { Head, useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import ReportLink from '../../Components/ReportLink';
import PhotoPicker from '../../Components/PhotoPicker';
import MapPicker from '../../Components/MapPicker';
import FormErrors from '../../Components/FormErrors';
import StatusBadge from '../../Components/StatusBadge';
import Icon from '../../Components/Icon';
import { useTranslations } from '../../hooks/useTranslations';

export default function Editor({ report, submitUrl, cancelUrl }) {
    const t = useTranslations();
    const editing = !!report;
    const form = useForm({ judul: report?.judul ?? '', lokasi: report?.lokasi ?? '', deskripsi: report?.deskripsi ?? '', latitude: report?.latitude ?? '', longitude: report?.longitude ?? '', foto: null, remove_photo: false });
    const submit = event => {
        event.preventDefault();
        if (form.processing) return;
        form.transform(data => editing ? { ...data, _method: 'put' } : data);
        form.post(submitUrl, { forceFormData: true });
    };
    return <>
        <Head title={t(editing ? 'Edit laporan' : 'Buat laporan')}/>
        <div className="container app-page feature-page report-editor">
            <nav className="breadcrumbs" aria-label={t('Jejak halaman')}><ReportLink href="/laporan">{t('Daftar laporan')}</ReportLink><span aria-hidden="true">/</span><span aria-current="page">{t(editing ? 'Edit laporan' : 'Buat laporan')}</span></nav>
            <div className="form-page-grid">
                <aside className="form-introduction editor-introduction"><span className="editor-symbol"><Icon name="report"/></span><p className="eyebrow">{t(editing ? 'LENGKAPI INFORMASINYA' : 'SATU LANGKAH UNTUK LINGKUNGAN')}</p><h1>{t(editing ? 'Laporan yang jelas.' : 'Kepedulianmu')}<br/>{t(editing ? 'Penanganan lebih terarah.' : 'mulai dari sini.')}</h1><p>{t(editing ? 'Perbaiki judul, lokasi, atau keterangan agar kondisi di lapangan tergambarkan dengan baik.' : 'Ceritakan kondisi sampah yang kamu temukan. Laporanmu akan tercatat dan bisa dipantau perkembangannya.')}</p><div className="help-card"><h2>{t(editing ? 'Status laporan saat ini' : 'Laporan yang mudah ditindaklanjuti')}</h2>{editing ? <StatusBadge status={report.status}/> : <ul>{['Gunakan lokasi dan patokan yang jelas.', 'Jelaskan kondisi sampah yang terlihat.', 'Periksa isian sebelum mengirim laporan.'].map(text => <li key={text}>{t(text)}</li>)}</ul>}</div></aside>
                <section className="form-panel" aria-labelledby="editor-title"><div className="form-panel-heading feature-panel-heading"><span className="settings-section-icon"><Icon name="report"/></span><div><h2 id="editor-title">{t(editing ? 'Edit laporan' : 'Buat laporan')}</h2><p>{t(editing ? 'Periksa kembali informasi sebelum menyimpan.' : 'Semua kolom perlu diisi.')}</p></div></div>
                    <FormErrors errors={form.errors}/>
                    <form onSubmit={submit} encType="multipart/form-data" aria-busy={form.processing} data-react-editor>
                        {['judul', 'lokasi'].map(name => <div className="form-field" key={name}><label htmlFor={name}>{t(name === 'judul' ? 'Judul laporan' : 'Lokasi')} <span className="required-label">{t('Wajib')}</span></label><input id={name} name={name} required maxLength="255" value={form.data[name]} onChange={event => form.setData(name, event.target.value)} aria-invalid={!!form.errors[name]}/>{form.errors[name] && <p className="field-error">{form.errors[name]}</p>}</div>)}
                        <MapPicker form={form}/>
                        <div className="form-field"><label htmlFor="deskripsi">{t('Keterangan')} <span className="required-label">{t('Wajib')}</span></label><textarea id="deskripsi" name="deskripsi" rows="6" required value={form.data.deskripsi} onChange={event => form.setData('deskripsi', event.target.value)} aria-invalid={!!form.errors.deskripsi}/>{form.errors.deskripsi && <p className="field-error">{form.errors.deskripsi}</p>}</div>
                        <PhotoPicker form={form} originalUrl={report?.photoUrl}/>
                        {form.progress && <progress max="100" value={form.progress.percentage} aria-label={t('Foto bukti sampah')}>{form.progress.percentage}%</progress>}
                        <div className="form-actions"><ReportLink href={cancelUrl} className="button button-outline">{t('Batal')}</ReportLink><button className="button button-forest" disabled={form.processing}>{t(form.processing ? (editing ? 'Menyimpan...' : 'Mengirim laporan...') : (editing ? 'Simpan perubahan' : 'Kirim laporan'))}<Icon name="check"/></button></div>
                    </form>
                </section>
            </div>
        </div>
    </>;
}
Editor.layout = page => <AppLayout>{page}</AppLayout>;

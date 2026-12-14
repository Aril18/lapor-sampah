import PhotoPicker from './PhotoPicker';
import { useTranslations } from '../hooks/useTranslations';

export default function CompletionEvidenceFields({ form }) {
    const t = useTranslations();
    return <><div className="form-field"><label htmlFor="completion_note">{t('Catatan penyelesaian')} <span className="required-label">{t('Wajib')}</span></label><textarea id="completion_note" required rows="4" maxLength="1000" value={form.data.note} onChange={event => form.setData('note',event.target.value)}/></div>
        <PhotoPicker form={form} required label="Foto bukti setelah penjemputan" saveHint="Foto disimpan saat penjemputan diselesaikan."/>
        {form.progress && <progress max="100" value={form.progress.percentage} aria-label={t('Mengunggah bukti penyelesaian')}>{form.progress.percentage}%</progress>}
    </>;
}

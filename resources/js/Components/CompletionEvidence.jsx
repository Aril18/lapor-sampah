import { useTranslations } from '../hooks/useTranslations';

export default function CompletionEvidence({ photoUrl, completed, note }) {
    const t = useTranslations();
    if (!completed) return null;
    return <section className="completion-evidence"><h2>{t('Bukti penjemputan selesai')}</h2><p className="field-hint">{t('Kondisi setelah sampah diangkut.')}</p>{photoUrl ? <a href={photoUrl} target="_blank" rel="noreferrer" aria-label={t('Buka foto bukti penyelesaian')}><img className="pickup-photo" src={photoUrl} alt={t('Foto bukti setelah penjemputan')}/></a> : <p className="field-hint">{t('Penjemputan lama ini belum memiliki foto bukti penyelesaian.')}</p>}{note && <p className="pickup-description">{note}</p>}</section>;
}

import { useEffect, useRef, useState } from 'react';
import ReportMap from './ReportMap';
import { useTranslations } from '../hooks/useTranslations';

export default function MapPicker({ form }) {
    const t = useTranslations();
    const [locating, setLocating] = useState(false);
    const [feedback, setFeedback] = useState('');
    const request = useRef(0);
    useEffect(() => () => { request.current++; }, []);
    const stop = () => { request.current++; setLocating(false); };
    const point = ({ lat, lng }) => {
        stop();
        form.setData(data => ({ ...data, latitude: lat.toFixed(7), longitude: lng.toFixed(7) }));
        setFeedback(t('Titik dipilih. Geser pin atau klik peta untuk menyesuaikan lokasi sampah.'));
    };
    const locate = () => {
        if (!navigator.geolocation) { setFeedback(t('Browser belum mendukung lokasi perangkat. Pilih titik langsung pada peta.')); return; }
        const current = ++request.current;
        setLocating(true);
        setFeedback(t('Izinkan akses lokasi jika browser menampilkan pertanyaan.'));
        navigator.geolocation.getCurrentPosition(position => {
            if (current !== request.current) return;
            point({ lat: position.coords.latitude, lng: position.coords.longitude });
            setFeedback(t('Perkiraan lokasi perangkat, ketelitian sekitar :accuracy meter. Sesuaikan pin ke tempat sampah ditemukan.', { accuracy: Math.ceil(position.coords.accuracy) }));
        }, error => {
            if (current !== request.current) return;
            setLocating(false);
            setFeedback(t({ 1: 'Izin lokasi belum diberikan. Kamu bisa memilih titik langsung pada peta.', 2: 'Lokasi perangkat belum bisa ditentukan. Pilih titik pada peta.', 3: 'Pencarian lokasi terlalu lama. Coba lagi atau pilih titik pada peta.' }[error.code] || 'Lokasi belum ditemukan. Pilih titik langsung pada peta.'));
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
    };
    return <fieldset className="map-picker form-field" data-map-picker>
        <legend>{t('Titik lokasi sampah')} <span className="required-label">{t('Opsional')}</span></legend>
        <p className="field-hint map-introduction">{t('Klik peta atau geser pin ke tempat sampah ditemukan. Sesuaikan titiknya setelah memakai lokasi perangkat.')}</p>
        <div className="map-actions"><button type="button" className="button button-outline button-small" disabled={locating} onClick={locate}>{t(locating ? 'Mencari lokasi...' : 'Gunakan lokasi saya')}</button><button type="button" className="button button-outline button-small" disabled={form.data.latitude === '' && form.data.longitude === ''} onClick={() => { stop(); form.setData(data => ({ ...data, latitude: '', longitude: '' })); setFeedback(''); }}>{t('Hapus titik')}</button></div>
        <ReportMap latitude={form.data.latitude} longitude={form.data.longitude} editable onPoint={point}/>
        {feedback && <p className="map-feedback" role="status">{feedback}</p>}
        <div className="coordinate-grid">{['latitude', 'longitude'].map((name, index) => <div key={name}><label htmlFor={name}>{t(index === 0 ? 'Lintang' : 'Bujur')}</label><input id={name} name={name} type="number" step="any" min={index === 0 ? -90 : -180} max={index === 0 ? 90 : 180} inputMode="decimal" value={form.data[name]} onChange={event => { stop(); form.setData(name, event.target.value); }} required={form.data[index === 0 ? 'longitude' : 'latitude'] !== ''} aria-invalid={!!form.errors[name]} aria-describedby="coordinate-hint"/>{form.errors[name] && <p className="field-error">{form.errors[name]}</p>}</div>)}</div>
        <p id="coordinate-hint" className="field-hint">{t('Terisi saat titik dipilih. Kamu juga bisa memasukkan koordinat secara manual.')}</p>
    </fieldset>;
}

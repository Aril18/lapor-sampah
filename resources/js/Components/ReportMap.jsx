import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { useTranslations } from '../hooks/useTranslations';

export default function ReportMap({ latitude, longitude, editable = false, onPoint }) {
    const canvas = useRef(null);
    const instance = useRef(null);
    const marker = useRef(null);
    const latest = useRef({ latitude, longitude, onPoint });
    latest.current = { latitude, longitude, onPoint };
    const { locale } = usePage().props;
    const t = useTranslations();
    const translate = useRef(t);
    translate.current = t;
    const [ready, setReady] = useState(0);
    const [feedback, setFeedback] = useState('');

    useEffect(() => {
        let cancelled = false;
        let map;
        let resize;
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const updateMotion = () => {
            if (!map) return;
            map.stop();
            for (const key of ['zoomAnimation', 'fadeAnimation', 'markerZoomAnimation', 'inertia']) map.options[key] = !motion.matches;
        };
        import('leaflet').then(({ default: L }) => {
            if (cancelled) return;
            const lat = latest.current.latitude;
            const lng = latest.current.longitude;
            const hasPoint = lat !== '' && lat != null && lng !== '' && lng != null;
            map = L.map(canvas.current, { scrollWheelZoom: false, zoomControl: false,
                zoomAnimation: !motion.matches, fadeAnimation: !motion.matches,
                markerZoomAnimation: !motion.matches, inertia: !motion.matches,
            }).setView(hasPoint ? [Number(lat), Number(lng)] : [-8.65, 115.2167], hasPoint ? 17 : 12);
            instance.current = { map, L };
            L.control.zoom({ position: 'topright', zoomInTitle: translate.current('Perbesar peta'), zoomOutTitle: translate.current('Perkecil peta') }).addTo(map);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).on('tileerror', () => { if (!cancelled) setFeedback('Sebagian peta belum termuat. Periksa koneksi internet atau gunakan koordinat dan alamat lokasi.'); }).addTo(map);
            if (editable) map.on('click', event => latest.current.onPoint?.(event.latlng.wrap()));
            motion.addEventListener('change', updateMotion);
            resize = new ResizeObserver(() => map.invalidateSize({ animate: false }));
            resize.observe(canvas.current);
            setReady(value => value + 1);
        }).catch(() => { if (!cancelled) setFeedback('Peta belum bisa dimuat. Koordinat dan alamat tetap dapat digunakan untuk menjelaskan lokasi.'); });
        return () => {
            cancelled = true;
            resize?.disconnect();
            motion.removeEventListener('change', updateMotion);
            map?.remove();
            instance.current = null;
            marker.current = null;
        };
    }, [locale, editable]);

    useEffect(() => {
        if (!instance.current) return;
        const { map, L } = instance.current;
        const lat = Number(latitude);
        const lng = Number(longitude);
        const valid = latitude !== '' && latitude != null && longitude !== '' && longitude != null &&
            Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
        if (!valid) {
            marker.current?.remove();
            marker.current = null;
            return;
        }
        if (marker.current) marker.current.setLatLng([lat, lng]);
        else {
            marker.current = L.marker([lat, lng], {
                draggable: editable,
                title: t(editable ? 'Lokasi sampah; geser untuk menyesuaikan' : 'Lokasi sampah yang dipilih pelapor'),
                icon: L.divIcon({ className: 'report-map-marker', html: '<span></span>', iconSize: [32, 36], iconAnchor: [16, 34] }),
            }).addTo(map);
            if (editable) marker.current.on('dragend', () => latest.current.onPoint?.(marker.current.getLatLng().wrap()));
        }
        if (!map.getBounds().contains([lat, lng])) map.setView([lat, lng], Math.max(map.getZoom(), 16), { animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches });
    }, [latitude, longitude, ready, locale, editable]);

    return <>
        <div ref={canvas} className="report-map" data-report-map aria-label={t('Titik lokasi laporan pada peta')}/>
        <p className="map-feedback" role="status">{t(feedback || (editable ? 'Pilih titik pada peta atau lengkapi lintang dan bujur.' : 'Titik yang dipilih pelapor.'))}</p>
    </>;
}

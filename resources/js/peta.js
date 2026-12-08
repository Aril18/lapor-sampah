import L from 'leaflet';
import { t } from './i18n';

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const initialCenter = [-8.65, 115.2167];
const markerIcon = L.divIcon({
    className: 'report-map-marker',
    html: '<span></span>',
    iconSize: [32, 36],
    iconAnchor: [16, 34],
});

function createMap(canvas, center, zoom, feedback) {
    const map = L.map(canvas, {
        scrollWheelZoom: false,
        zoomControl: false,
        zoomAnimation: !reducedMotion.matches,
        fadeAnimation: !reducedMotion.matches,
        markerZoomAnimation: !reducedMotion.matches,
        inertia: !reducedMotion.matches,
    }).setView(center, zoom);

    L.control.zoom({
        position: 'topright',
        zoomInTitle: t('Perbesar peta'),
        zoomOutTitle: t('Perkecil peta'),
    }).addTo(map);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).on('tileerror', () => {
        feedback.textContent = t('Sebagian peta belum termuat. Periksa koneksi internet atau gunakan koordinat dan alamat lokasi.');
    }).addTo(map);

    reducedMotion.addEventListener('change', () => {
        map.stop();
        map.options.zoomAnimation = !reducedMotion.matches;
        map.options.fadeAnimation = !reducedMotion.matches;
        map.options.markerZoomAnimation = !reducedMotion.matches;
        map.options.inertia = !reducedMotion.matches;
    });

    return map;
}

for (const picker of document.querySelectorAll('[data-map-picker]')) {
    const latitude = picker.querySelector('[name="latitude"]');
    const longitude = picker.querySelector('[name="longitude"]');
    const feedback = picker.querySelector('[data-map-feedback]');
    const locateButton = picker.querySelector('[data-locate]');
    const clearButton = picker.querySelector('[data-clear-point]');

    function selectedPoint() {
        if (latitude.value === '' || longitude.value === '') return null;
        const lat = Number(latitude.value);
        const lng = Number(longitude.value);
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
        return [lat, lng];
    }

    const point = selectedPoint();
    const map = createMap(picker.querySelector('[data-map-canvas]'), point || initialCenter, point ? 17 : 12, feedback);
    let marker = null;
    let locationRequest = 0;

    function cancelLocationRequest() {
        locationRequest++;
        locateButton.disabled = false;
        locateButton.textContent = t('Gunakan lokasi saya');
    }

    function syncMarker(panToPoint = false) {
        const point = selectedPoint();
        clearButton.disabled = latitude.value === '' && longitude.value === '';

        if (!point) {
            if (marker) map.removeLayer(marker);
            marker = null;
            feedback.textContent = t('Pilih titik pada peta atau lengkapi lintang dan bujur.');
            return;
        }

        if (marker) {
            marker.setLatLng(point);
        } else {
            marker = L.marker(point, { draggable: true, icon: markerIcon, title: t('Lokasi sampah; geser untuk menyesuaikan') }).addTo(map);
            marker.on('dragstart', cancelLocationRequest);
            marker.on('dragend', () => selectPoint(marker.getLatLng()));
        }

        if (panToPoint) map.setView(point, Math.max(map.getZoom(), 16), { animate: !reducedMotion.matches });
        feedback.textContent = t('Titik dipilih. Geser pin atau klik peta untuk menyesuaikan lokasi sampah.');
    }

    function selectPoint(position) {
        latitude.value = position.lat.toFixed(7);
        longitude.value = position.lng.toFixed(7);
        syncMarker();
    }

    map.on('click', event => {
        cancelLocationRequest();
        selectPoint(event.latlng.wrap());
    });

    for (const input of [latitude, longitude]) {
        input.addEventListener('input', () => {
            cancelLocationRequest();
            syncMarker(true);
        });
    }

    clearButton.addEventListener('click', () => {
        cancelLocationRequest();
        latitude.value = '';
        longitude.value = '';
        syncMarker();
    });

    locateButton.disabled = false;
    locateButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            feedback.textContent = t('Browser belum mendukung lokasi perangkat. Pilih titik langsung pada peta.');
            return;
        }
        const request = ++locationRequest;
        locateButton.disabled = true;
        locateButton.textContent = t('Mencari lokasi...');
        feedback.textContent = t('Izinkan akses lokasi jika browser menampilkan pertanyaan.');

        navigator.geolocation.getCurrentPosition(position => {
            if (request !== locationRequest) return;
            selectPoint({ lat: position.coords.latitude, lng: position.coords.longitude });
            map.setView(selectedPoint(), 17, { animate: !reducedMotion.matches });
            feedback.textContent = t('Perkiraan lokasi perangkat, ketelitian sekitar :accuracy meter. Sesuaikan pin ke tempat sampah ditemukan.', { accuracy: Math.ceil(position.coords.accuracy) });
            locateButton.disabled = false;
            locateButton.textContent = t('Gunakan lokasi saya');
        }, error => {
            if (request !== locationRequest) return;
            const messages = {
                1: t('Izin lokasi belum diberikan. Kamu bisa memilih titik langsung pada peta.'),
                2: t('Lokasi perangkat belum bisa ditentukan. Pilih titik pada peta.'),
                3: t('Pencarian lokasi terlalu lama. Coba lagi atau pilih titik pada peta.'),
            };
            feedback.textContent = messages[error.code] || t('Lokasi belum ditemukan. Pilih titik langsung pada peta.');
            locateButton.disabled = false;
            locateButton.textContent = t('Gunakan lokasi saya');
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
    });

    syncMarker();
}

for (const canvas of document.querySelectorAll('[data-report-map]')) {
    const feedback = canvas.parentElement.querySelector('[data-map-feedback]');
    const point = [Number(canvas.dataset.latitude), Number(canvas.dataset.longitude)];
    const map = createMap(canvas, point, 17, feedback);
    L.marker(point, { icon: markerIcon, title: t('Lokasi sampah yang dipilih pelapor') }).addTo(map);
}

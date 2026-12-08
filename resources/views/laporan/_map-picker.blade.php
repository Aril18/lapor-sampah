@php
    $latitude = old('latitude', $laporan->latitude);
    $longitude = old('longitude', $laporan->longitude);
    $latitude = is_scalar($latitude) ? $latitude : '';
    $longitude = is_scalar($longitude) ? $longitude : '';
@endphp
<fieldset class="map-picker form-field" data-map-picker>
    <legend>{{ __('Titik lokasi sampah') }} <span class="required-label">{{ __('Opsional') }}</span></legend>
    <p class="field-hint map-introduction">{{ __('Klik peta atau geser pin ke tempat sampah ditemukan. Sesuaikan titiknya setelah memakai lokasi perangkat.') }}</p>
    <div class="map-actions">
        <button type="button" class="button button-outline button-small" data-locate disabled>{{ __('Gunakan lokasi saya') }}</button>
        <button type="button" class="button button-outline button-small" data-clear-point disabled>{{ __('Hapus titik') }}</button>
    </div>
    <div class="report-map" data-map-canvas aria-label="{{ __('Peta untuk memilih lokasi sampah') }}"></div>
    <p class="map-feedback" data-map-feedback role="status" aria-live="polite">{{ __('Pilih titik pada peta atau isi koordinat di bawah.') }}</p>
    <div class="coordinate-grid">
        <div>
            <label for="latitude">{{ __('Lintang') }}</label>
            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ $latitude }}" inputmode="decimal"
                placeholder="{{ __('Contoh: -8.6500') }}" aria-describedby="coordinate-hint{{ $errors->has('latitude') ? ' latitude-error' : '' }}" @error('latitude') aria-invalid="true" @enderror>
            @error('latitude')<p id="latitude-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="longitude">{{ __('Bujur') }}</label>
            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ $longitude }}" inputmode="decimal"
                placeholder="{{ __('Contoh: 115.2167') }}" aria-describedby="coordinate-hint{{ $errors->has('longitude') ? ' longitude-error' : '' }}" @error('longitude') aria-invalid="true" @enderror>
            @error('longitude')<p id="longitude-error" class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <p id="coordinate-hint" class="field-hint">{{ __('Terisi saat titik dipilih. Kamu juga bisa memasukkan koordinat secara manual.') }}</p>
</fieldset>

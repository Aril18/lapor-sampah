<div class="form-field report-photo-field" data-report-photo-picker>
    <label for="foto">{{ __('Foto bukti sampah') }} <span class="required-label">{{ __('Opsional') }}</span></label>
    <div class="report-photo-upload">
        <div class="report-photo-preview" data-evidence-preview @if(!$laporan->photo_path) hidden @endif>
            <img data-evidence-image data-original-src="{{ $laporan->photoUrl() ?? '' }}" @if($laporan->photo_path) src="{{ $laporan->photoUrl() }}" @endif alt="{{ __('Pratinjau foto bukti') }}">
        </div>
        <div class="report-photo-placeholder" data-evidence-placeholder @if($laporan->photo_path) hidden @endif>
            <span class="settings-section-icon"><x-icon name="camera"/></span>
            <p>{{ __('Tambahkan foto agar kondisi sampah lebih jelas.') }}</p>
        </div>
        <div class="report-photo-controls">
            <input id="foto" name="foto" type="file" class="visually-hidden evidence-input" accept="image/jpeg,image/png,image/webp" aria-describedby="foto-hint foto-save-hint" @error('foto') aria-invalid="true" @enderror>
            <label for="foto" class="button button-outline button-small"><x-icon name="camera"/>{{ __('Pilih foto sampah') }}</label>
            <p id="foto-hint" class="field-hint">{{ __('JPG, PNG, atau WebP. Maksimal 2 MB.') }}</p>
            <p id="foto-save-hint" class="field-hint">{{ __('Foto disimpan bersama laporan.') }}</p>
            <p class="field-hint selected-photo" data-evidence-filename role="status"></p>
            <p class="field-error" data-evidence-error role="alert" hidden></p>
            @error('foto')<p class="field-error">{{ $message }}</p>@enderror
            @if($errors->any())<p class="field-hint">{{ __('Pilih kembali foto jika pengiriman sebelumnya gagal.') }}</p>@endif
            @if($laporan->photo_path)
                <label class="checkbox-field"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))>{{ __('Hapus foto bukti') }}</label>
            @endif
        </div>
    </div>
</div>

@if($errors->any())
    <div class="notice notice-error" role="alert">
        <strong>Ada isian yang perlu diperiksa.</strong>
        <ul>
            @foreach(['judul', 'lokasi', 'deskripsi'] as $field)
                @error($field)<li><a href="#{{ $field }}">{{ $message }}</a></li>@enderror
            @endforeach
        </ul>
    </div>
@endif

<div class="form-field">
    <label for="judul">Judul laporan <span class="required-label">Wajib</span></label>
    <input id="judul" name="judul" type="text" value="{{ old('judul', $laporan->judul) }}" required maxlength="255"
        placeholder="Contoh: Sampah menumpuk di balai banjar"
        aria-describedby="judul-hint{{ $errors->has('judul') ? ' judul-error' : '' }}" @error('judul') aria-invalid="true" @enderror>
    <p id="judul-hint" class="field-hint">Beri judul singkat yang menjelaskan kondisinya.</p>
    @error('judul')<p class="field-error" id="judul-error">{{ $message }}</p>@enderror
</div>

<div class="form-field">
    <label for="lokasi">Lokasi <span class="required-label">Wajib</span></label>
    <input id="lokasi" name="lokasi" type="text" value="{{ old('lokasi', $laporan->lokasi) }}" required maxlength="255"
        placeholder="Contoh: Depan Balai Banjar Abian, Jl. Melati"
        aria-describedby="lokasi-hint{{ $errors->has('lokasi') ? ' lokasi-error' : '' }}" @error('lokasi') aria-invalid="true" @enderror>
    <p id="lokasi-hint" class="field-hint">Sebutkan jalan, banjar, atau patokan agar lokasi mudah ditemukan.</p>
    @error('lokasi')<p class="field-error" id="lokasi-error">{{ $message }}</p>@enderror
</div>

<div class="form-field">
    <label for="deskripsi">Keterangan <span class="required-label">Wajib</span></label>
    <textarea id="deskripsi" name="deskripsi" rows="6" required
        placeholder="Ceritakan jenis sampah, kondisinya, dan bagian lokasi yang terdampak."
        aria-describedby="deskripsi-hint{{ $errors->has('deskripsi') ? ' deskripsi-error' : '' }}" @error('deskripsi') aria-invalid="true" @enderror>{{ old('deskripsi', $laporan->deskripsi) }}</textarea>
    <p id="deskripsi-hint" class="field-hint">Keterangan yang jelas membantu memahami penanganan yang diperlukan.</p>
    @error('deskripsi')<p class="field-error" id="deskripsi-error">{{ $message }}</p>@enderror
</div>

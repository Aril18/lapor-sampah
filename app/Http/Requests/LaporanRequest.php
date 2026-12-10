<?php

namespace App\Http\Requests;

use App\Models\Laporan;
use Illuminate\Foundation\Http\FormRequest;

class LaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $laporan = $this->route('laporan');

        return $laporan
            ? $this->user()?->can('update', $laporan) ?? false
            : $this->user()?->can('create', Laporan::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => __(':attribute perlu diisi.'),
            'string' => __(':attribute harus berupa teks.'),
            'max' => __(':attribute maksimal :max karakter.'),
            'foto.max' => __('Foto maksimal 2 MB.'),
            'foto.image' => __('Gunakan foto JPG, PNG, atau WebP.'),
            'foto.mimes' => __('Gunakan foto JPG, PNG, atau WebP.'),
            'foto.uploaded' => __('Foto gagal diunggah. Periksa ukuran file dan coba lagi.'),
            'required_with' => __('Lengkapi lintang dan bujur untuk menyimpan titik lokasi.'),
            'numeric' => __(':attribute harus berupa angka.'),
            'latitude.between' => __('Lintang harus berada antara -90 dan 90.'),
            'longitude.between' => __('Bujur harus berada antara -180 dan 180.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => __('Judul laporan'),
            'lokasi' => __('Lokasi'),
            'deskripsi' => __('Keterangan'),
            'latitude' => __('Lintang'),
            'longitude' => __('Bujur'),
            'foto' => __('Foto bukti sampah'),
            'remove_photo' => __('Hapus foto bukti'),
        ];
    }
}

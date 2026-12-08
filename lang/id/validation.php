<?php

return [
    'required' => ':attribute perlu diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => 'Masukkan alamat email yang valid.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'numeric' => ':attribute harus berupa angka.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berupa file dengan jenis: :values.',
    'uploaded' => ':attribute gagal diunggah. Periksa ukuran file dan coba lagi.',
    'current_password' => 'Password saat ini belum sesuai.',
    'unique' => ':attribute sudah digunakan.',
    'in' => 'Pilihan :attribute belum sesuai.',
    'confirmed' => 'Konfirmasi :attribute belum sama.',
    'required_with' => ':attribute perlu diisi saat :values diisi.',
    'min' => [
        'string' => ':attribute minimal :min karakter.',
        'numeric' => ':attribute minimal :min.',
        'file' => ':attribute minimal :min kilobyte.',
        'array' => ':attribute minimal :min isian.',
    ],
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'file' => ':attribute maksimal :max kilobyte.',
        'numeric' => ':attribute maksimal :max.',
        'array' => ':attribute maksimal :max isian.',
    ],
    'between' => [
        'numeric' => ':attribute harus berada antara :min dan :max.',
        'string' => ':attribute harus berisi :min sampai :max karakter.',
    ],
    'attributes' => [
        'locale' => 'bahasa', 'page' => 'halaman', 'q' => 'kata pencarian',
        'sort' => 'urutan', 'status' => 'status', 'remove_avatar' => 'hapus foto',
        'email' => 'Email', 'password' => 'Password',
    ],
];

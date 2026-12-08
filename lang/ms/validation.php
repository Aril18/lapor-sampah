<?php

return [
    'required' => ':attribute perlu diisi.',
    'string' => ':attribute mestilah teks.',
    'email' => 'Masukkan alamat e-mel yang sah.',
    'boolean' => ':attribute mestilah benar atau palsu.',
    'integer' => ':attribute mestilah nombor bulat.',
    'numeric' => ':attribute mestilah nombor.',
    'image' => ':attribute mestilah imej.',
    'mimes' => ':attribute mestilah fail jenis: :values.',
    'uploaded' => ':attribute gagal dimuat naik. Semak saiz fail dan cuba lagi.',
    'current_password' => 'Kata laluan semasa tidak sepadan.',
    'unique' => ':attribute telah digunakan.',
    'in' => 'Pilihan :attribute tidak sah.',
    'confirmed' => 'Pengesahan :attribute tidak sepadan.',
    'required_with' => ':attribute perlu diisi apabila :values diisi.',
    'min' => [
        'string' => ':attribute sekurang-kurangnya :min aksara.',
        'numeric' => ':attribute sekurang-kurangnya :min.',
        'file' => ':attribute sekurang-kurangnya :min kilobait.',
        'array' => ':attribute sekurang-kurangnya :min item.',
    ],
    'max' => [
        'string' => ':attribute tidak boleh melebihi :max aksara.',
        'file' => ':attribute tidak boleh melebihi :max kilobait.',
        'numeric' => ':attribute tidak boleh melebihi :max.',
        'array' => ':attribute tidak boleh melebihi :max item.',
    ],
    'between' => [
        'numeric' => ':attribute mestilah antara :min hingga :max.',
        'string' => ':attribute mestilah antara :min hingga :max aksara.',
    ],
    'attributes' => [
        'locale' => 'bahasa', 'page' => 'halaman', 'q' => 'kata carian',
        'sort' => 'susunan', 'status' => 'status', 'remove_avatar' => 'padam foto',
        'email' => 'E-mel', 'password' => 'Kata laluan',
    ],
];

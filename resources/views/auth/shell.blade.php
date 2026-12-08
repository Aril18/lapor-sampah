@extends('layouts.app')
@section('content')
    <div class="container app-page">
        <div class="auth-layout">
            <aside class="auth-intro" data-reveal>
                <p class="eyebrow light">SATU AKUN UNTUK IKUT PEDULI</p>
                <h1>Langkah kecilmu.<br>Lingkungan yang<br><em>lebih baik.</em></h1>
                <p>Simpan laporanmu dalam satu akun dan ikuti perkembangannya dari Baru sampai Selesai.</p>
                <img src="{{ asset('images/banjar.jpg') }}" alt="Ilustrasi warga membersihkan lingkungan banjar Bali" width="1774" height="887">
            </aside>
            <section class="auth-panel" aria-labelledby="auth-title" data-reveal>
                @yield('auth-form')
            </section>
        </div>
    </div>
@endsection

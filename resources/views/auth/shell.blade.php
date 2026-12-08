@extends('layouts.app')
@section('content')
    <div class="container app-page">
        <div class="auth-layout">
            <aside class="auth-intro" data-reveal>
                <p class="eyebrow light">{{ __('SATU AKUN UNTUK IKUT PEDULI') }}</p>
                <h1>{{ __('Langkah kecilmu.') }}<br>{{ __('Lingkungan yang') }}<br><em>{{ __('lebih baik.') }}</em></h1>
                <p>{{ __('Simpan laporanmu dalam satu akun dan ikuti perkembangannya dari Baru sampai Selesai.') }}</p>
                <img src="{{ asset('images/banjar.jpg') }}" alt="{{ __('Ilustrasi warga membersihkan lingkungan banjar Bali') }}" width="1774" height="887">
            </aside>
            <section class="auth-panel" aria-labelledby="auth-title" data-reveal>
                @yield('auth-form')
            </section>
        </div>
    </div>
@endsection

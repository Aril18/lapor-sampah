@extends('layouts.app')
@section('title', 'Buat laporan ? Lapor Sampah')
@section('content')
    <div class="container app-page">
        <nav class="breadcrumbs" aria-label="Jejak halaman"><a href="{{ route('laporan.index') }}">Daftar laporan</a><span aria-hidden="true">/</span><span aria-current="page">Buat laporan</span></nav>
        <div class="form-page-grid">
            <aside class="form-introduction" data-reveal>
                <p class="eyebrow">SATU LANGKAH UNTUK LINGKUNGAN</p>
                <h1>Kepedulianmu<br>mulai dari sini.</h1>
                <p>Ceritakan kondisi sampah yang kamu temukan. Laporanmu akan tercatat dan bisa dipantau perkembangannya.</p>
                <div class="help-card">
                    <h2>Laporan yang mudah ditindaklanjuti</h2>
                    <ul><li>Gunakan lokasi dan patokan yang jelas.</li><li>Jelaskan kondisi sampah yang terlihat.</li><li>Periksa isian sebelum mengirim laporan.</li></ul>
                </div>
                <div class="form-note"><x-status-badge status="Baru"/><p>Laporan yang baru dikirim otomatis mendapat status Baru.</p></div>
            </aside>
            <section class="form-panel" aria-labelledby="create-title" data-reveal>
                <div class="form-panel-heading"><h2 id="create-title">Buat laporan</h2><p>Semua kolom perlu diisi.</p></div>
                <form method="POST" action="{{ route('laporan.store') }}" data-prevent-double>
                    @csrf
                    @include('laporan._form')
                    <div class="form-actions">
                        <a href="{{ route('laporan.index') }}" class="button button-outline">Batal</a>
                        <button type="submit" class="button button-forest" data-loading-text="Mengirim laporan?">Kirim laporan</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

@extends('layouts.app')
@section('title', __('Buat laporan').' - Lapor Sampah')
@section('content')
    <div class="container app-page feature-page report-editor">
        <nav class="breadcrumbs" aria-label="{{ __('Jejak halaman') }}"><a href="{{ route('laporan.index') }}">{{ __('Daftar laporan') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('Buat laporan') }}</span></nav>
        <div class="form-page-grid">
            <aside class="form-introduction editor-introduction" data-reveal>
                <span class="editor-symbol"><x-icon name="report"/></span>
                <p class="eyebrow">{{ __('SATU LANGKAH UNTUK LINGKUNGAN') }}</p>
                <h1>{{ __('Kepedulianmu') }}<br>{{ __('mulai dari sini.') }}</h1>
                <p>{{ __('Ceritakan kondisi sampah yang kamu temukan. Laporanmu akan tercatat dan bisa dipantau perkembangannya.') }}</p>
                <div class="help-card">
                    <h2>{{ __('Laporan yang mudah ditindaklanjuti') }}</h2>
                    <ul><li>{{ __('Gunakan lokasi dan patokan yang jelas.') }}</li><li>{{ __('Jelaskan kondisi sampah yang terlihat.') }}</li><li>{{ __('Periksa isian sebelum mengirim laporan.') }}</li></ul>
                </div>
                <div class="form-note"><x-status-badge status="Baru"/><p>{{ __('Laporan yang baru dikirim otomatis mendapat status Baru.') }}</p></div>
            </aside>
            <section class="form-panel" aria-labelledby="create-title" data-reveal>
                <div class="form-panel-heading feature-panel-heading"><span class="settings-section-icon"><x-icon name="plus"/></span><div><h2 id="create-title">{{ __('Buat laporan') }}</h2><p>{{ __('Semua kolom perlu diisi.') }}</p></div></div>
                <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" data-prevent-double data-report-editor>
                    @csrf
                    @include('laporan._form')
                    <div class="form-actions">
                        <a href="{{ route('laporan.index') }}" class="button button-outline">{{ __('Batal') }}</a>
                        <button type="submit" class="button button-forest" data-loading-text="{{ __('Mengirim laporan...') }}">{{ __('Kirim laporan') }}<x-icon name="arrow-up-right"/></button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

@extends('layouts.app')
@section('title', __('Lingkungan bersih, mulai dari kita').' - Lapor Sampah')
@section('content')
    <section class="home-hero" aria-labelledby="hero-title">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="container hero-grid">
            <div class="hero-copy" data-reveal>
                <p class="eyebrow light hero-label"><x-icon name="leaf"/>{{ __('PEDULI LINGKUNGAN SEKITAR') }}</p>
                <h1 id="hero-title">{{ __('Lihat sampah.') }}<br>{{ __('Mulai sebuah') }} <em>{{ __('perubahan.') }}</em></h1>
                <p class="hero-description">{{ __('Satu laporan kecil bisa membuat lingkungan lebih nyaman. Catat lokasinya, sampaikan kondisinya, dan pantau sampai ditangani.') }}</p>
                <div class="button-group">
                    <a href="{{ route('laporan.create') }}" class="button button-lime button-large">{{ __('Buat laporan') }}<x-icon name="arrow-up-right"/></a>
                    <a href="{{ route('laporan.index') }}" class="button button-ghost button-large">{{ __('Pantau laporan') }}<x-icon name="arrow-right"/></a>
                </div>
                <div class="hero-footnote"><span class="small-leaf" aria-hidden="true"></span>{{ __('Untuk banjar yang lebih bersih dan nyaman.') }}</div>
            </div>
            <div class="hero-visual" data-reveal>
                <div class="hero-orbit" aria-hidden="true"></div>
                <div class="photo-frame">
                    <img src="{{ asset('images/banjar.jpg') }}" alt="{{ __('Ilustrasi warga memungut sampah di lingkungan banjar Bali') }}" width="1774" height="887" fetchpriority="high">
                    <span class="hero-photo-caption"><x-icon name="pin"/>{{ __('Untuk banjar yang lebih bersih dan nyaman.') }}</span>
                </div>
                <span class="hero-leaf-seal" aria-hidden="true"><x-icon name="leaf"/></span>
                <div class="hero-summary">
                    <div class="summary-heading">
                        <span class="summary-icon"><x-icon name="activity"/></span>
                        <div><strong>{{ __(auth()->check() && !auth()->user()->is_admin ? 'Pantauan laporanmu' : 'Pantauan lingkungan') }}</strong><span>{{ __('Perkembangan penanganan sampah') }}</span></div>
                        <span class="summary-total">{{ __(':count laporan', ['count' => $counts->sum()]) }}</span>
                    </div>
                    <div class="summary-counts">
                        @foreach(['Baru', 'Ditangani', 'Selesai'] as $status)
                            <div><strong>{{ $counts->get($status, 0) }}</strong><span>{{ __($status) }}</span></div>
                        @endforeach
                    </div>
                    <a href="{{ route('laporan.index') }}" class="summary-link">{{ __('Lihat perkembangan laporan') }}<x-icon name="arrow-up-right"/></a>
                </div>
            </div>
        </div>
        <div class="container hero-bottom">
            <span><x-icon name="leaf"/>{{ __('Lingkungan yang bersih dimulai dari kepedulian kita.') }}</span>
            <a href="#cara-kerja">{{ __('Kenali alur pelaporan') }}<x-icon name="arrow-down"/></a>
        </div>
    </section>

    <section class="section section-reports" aria-labelledby="latest-title">
        <div class="container">
            <div class="section-heading" data-reveal>
                <div><p class="eyebrow">{{ __('KABAR DARI LINGKUNGAN') }}</p><h2 id="latest-title">{{ __('Setiap laporan berarti.') }}</h2><p>{{ __('Pantau kondisi yang dilaporkan dan perkembangan penanganannya.') }}</p></div>
                <a class="text-link" href="{{ route('laporan.index') }}">{{ __('Semua laporan') }}</a>
            </div>
            <div class="report-grid">
                @forelse($latestReports as $laporan)
                    <article class="report-card" data-reveal>
                        <div class="report-card-top"><x-status-badge :status="$laporan->status"/><time datetime="{{ $laporan->created_at->toDateString() }}">{{ $laporan->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y') }}</time></div>
                        <h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3>
                        <p class="report-location">{{ $laporan->lokasi }}</p>
                        <p class="report-excerpt">{{ \Illuminate\Support\Str::limit($laporan->deskripsi, 150) }}</p>
                        <a class="text-link card-link" href="{{ route('laporan.show', $laporan) }}">{{ __('Lihat detail laporan') }}</a>
                    </article>
                @empty
                    <div class="empty-state home-empty" data-reveal>
                        <span class="home-empty-art" aria-hidden="true"><x-icon name="leaf"/><span><x-icon name="check"/></span></span>
                        @auth
                        <h3>{{ __('Jadi yang pertama peduli.') }}</h3>
                        <p>{{ __('Belum ada laporan. Temukan sampah di sekitarmu? Ceritakan kondisinya lewat laporan pertama.') }}</p>
                        <a class="button button-forest" href="{{ route('laporan.create') }}">{{ __('Buat laporan pertama') }}</a>
                        @else
                        <h3>{{ __('Satu akun untuk laporanmu.') }}</h3><p>{{ __('Masuk untuk melihat dan memantau laporan yang kamu kirim.') }}</p><a class="button button-forest" href="{{ route('login') }}">{{ __('Masuk ke akun') }}</a>
                        @endauth
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="section section-process" aria-labelledby="process-title">
        <div class="container process-layout">
            <div class="process-intro" data-reveal>
                <p class="eyebrow">{{ __('DARI PEDULI JADI AKSI') }}</p>
                <h2 id="process-title">{{ __('Langkah sederhana.') }}<br>{{ __('Dampak yang terasa.') }}</h2>
                <p>{{ __('Kamu cukup mencatat kondisi yang ditemukan. Perkembangannya bisa dilihat kembali kapan saja.') }}</p>
                <a class="button button-forest" href="{{ route('laporan.create') }}">{{ __('Mulai melapor') }}</a>
            </div>
            <div class="process-steps">
                <article class="process-step" data-reveal><span class="process-number" aria-hidden="true">01</span><span class="process-icon"><x-icon name="pin"/></span><div><h3>{{ __('Ceritakan kondisinya') }}</h3><p>{{ __('Tulis judul, lokasi yang mudah ditemukan, dan keterangan sampah yang menumpuk.') }}</p></div></article>
                <article class="process-step" data-reveal><span class="process-number" aria-hidden="true">02</span><span class="process-icon"><x-icon name="report"/></span><div><h3>{{ __('Kirim laporanmu') }}</h3><p>{{ __('Laporan tersimpan dengan status Baru dan bisa dilihat di daftar laporan.') }}</p></div></article>
                <article class="process-step" data-reveal><span class="process-number" aria-hidden="true">03</span><span class="process-icon"><x-icon name="check"/></span><div><h3>{{ __('Pantau sampai selesai') }}</h3><p>{{ __('Ikuti perubahan dari Baru ke Ditangani, kemudian Selesai saat penanganan berakhir.') }}</p></div></article>
            </div>
        </div>
    </section>
    <section class="home-invitation">
        <div class="container invitation-panel" data-reveal>
            <div><p class="eyebrow light">{{ __('DARI PEDULI JADI AKSI') }}</p><h2>{{ __('Lingkungan yang bersih dimulai dari kepedulian kita.') }}</h2></div>
            <a class="button button-lime button-large" href="{{ route('laporan.create') }}">{{ __('Mulai melapor') }}<x-icon name="arrow-up-right"/></a>
            <x-icon name="leaf" class="invitation-leaf"/>
        </div>
    </section>
@endsection

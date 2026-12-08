@extends('layouts.app')
@section('title', 'Lapor Sampah — Lingkungan bersih, mulai dari kita')
@section('content')
    <section class="home-hero" aria-labelledby="hero-title">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="container hero-grid">
            <div class="hero-copy" data-reveal>
                <p class="eyebrow light">PEDULI LINGKUNGAN SEKITAR</p>
                <h1 id="hero-title">Lihat sampah.<br>Mulai sebuah <em>perubahan.</em></h1>
                <p class="hero-description">Satu laporan kecil bisa membuat lingkungan lebih nyaman. Catat lokasinya, sampaikan kondisinya, dan pantau sampai ditangani.</p>
                <div class="button-group">
                    <a href="{{ route('laporan.create') }}" class="button button-lime button-large">Buat laporan</a>
                    <a href="{{ route('laporan.index') }}" class="button button-ghost button-large">Pantau laporan</a>
                </div>
                <div class="hero-footnote"><span class="small-leaf" aria-hidden="true"></span>Untuk banjar yang lebih bersih dan nyaman.</div>
            </div>
            <div class="hero-visual" data-reveal>
                <div class="photo-frame">
                    <img src="{{ asset('images/banjar.jpg') }}" alt="Ilustrasi warga memungut sampah di lingkungan banjar Bali" width="1774" height="887" fetchpriority="high">
                </div>
                <div class="hero-summary">
                    <div class="summary-heading">
                        <span class="summary-icon" aria-hidden="true"></span>
                        <div><strong>{{ auth()->check() && !auth()->user()->is_admin ? 'Pantauan laporanmu' : 'Pantauan lingkungan' }}</strong><span>Perkembangan penanganan sampah</span></div>
                        <span class="summary-total">{{ $counts->sum() }} laporan</span>
                    </div>
                    <div class="summary-counts">
                        @foreach(['Baru', 'Ditangani', 'Selesai'] as $status)
                            <div><strong>{{ $counts->get($status, 0) }}</strong><span>{{ $status }}</span></div>
                        @endforeach
                    </div>
                    <a href="{{ route('laporan.index') }}" class="summary-link">Lihat perkembangan laporan</a>
                </div>
            </div>
        </div>
        <div class="container hero-bottom"><a href="#cara-kerja">Kenali alur pelaporan</a></div>
    </section>

    <section class="section section-reports" aria-labelledby="latest-title">
        <div class="container">
            <div class="section-heading" data-reveal>
                <div><p class="eyebrow">KABAR DARI LINGKUNGAN</p><h2 id="latest-title">Setiap laporan berarti.</h2><p>Pantau kondisi yang dilaporkan dan perkembangan penanganannya.</p></div>
                <a class="text-link" href="{{ route('laporan.index') }}">Semua laporan</a>
            </div>
            <div class="report-grid">
                @forelse($latestReports as $laporan)
                    <article class="report-card" data-reveal>
                        <div class="report-card-top"><x-status-badge :status="$laporan->status"/><time datetime="{{ $laporan->created_at->toDateString() }}">{{ $laporan->created_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}</time></div>
                        <h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3>
                        <p class="report-location">{{ $laporan->lokasi }}</p>
                        <p class="report-excerpt">{{ \Illuminate\Support\Str::limit($laporan->deskripsi, 150) }}</p>
                        <a class="text-link card-link" href="{{ route('laporan.show', $laporan) }}">Lihat detail laporan</a>
                    </article>
                @empty
                    <div class="empty-state home-empty" data-reveal>
                        <span class="empty-symbol" aria-hidden="true"></span>
                        @auth
                        <h3>Jadi yang pertama peduli.</h3>
                        <p>Belum ada laporan. Temukan sampah di sekitarmu? Ceritakan kondisinya lewat laporan pertama.</p>
                        <a class="button button-forest" href="{{ route('laporan.create') }}">Buat laporan pertama</a>
                        @else
                        <h3>Satu akun untuk laporanmu.</h3><p>Masuk untuk melihat dan memantau laporan yang kamu kirim.</p><a class="button button-forest" href="{{ route('login') }}">Masuk ke akun</a>
                        @endauth
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section id="cara-kerja" class="section section-process" aria-labelledby="process-title">
        <div class="container process-layout">
            <div class="process-intro" data-reveal>
                <p class="eyebrow">DARI PEDULI JADI AKSI</p>
                <h2 id="process-title">Langkah sederhana.<br>Dampak yang terasa.</h2>
                <p>Kamu cukup mencatat kondisi yang ditemukan. Perkembangannya bisa dilihat kembali kapan saja.</p>
                <a class="button button-forest" href="{{ route('laporan.create') }}">Mulai melapor</a>
            </div>
            <div class="process-steps">
                <article class="process-step" data-reveal><span class="step-symbol symbol-location" aria-hidden="true"></span><div><h3>Ceritakan kondisinya</h3><p>Tulis judul, lokasi yang mudah ditemukan, dan keterangan sampah yang menumpuk.</p></div></article>
                <article class="process-step" data-reveal><span class="step-symbol symbol-report" aria-hidden="true"></span><div><h3>Kirim laporanmu</h3><p>Laporan tersimpan dengan status Baru dan bisa dilihat di daftar laporan.</p></div></article>
                <article class="process-step" data-reveal><span class="step-symbol symbol-done" aria-hidden="true"></span><div><h3>Pantau sampai selesai</h3><p>Ikuti perubahan dari Baru ke Ditangani, kemudian Selesai saat penanganan berakhir.</p></div></article>
            </div>
        </div>
    </section>
@endsection

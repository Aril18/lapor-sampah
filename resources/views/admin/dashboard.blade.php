@extends('layouts.app')
@section('title', 'Dashboard admin - Lapor Sampah')
@section('content')
    <div class="container app-page">
        <div class="page-heading" data-reveal>
            <div><p class="eyebrow">RUANG PENGELOLA</p><h1>Dashboard admin</h1><p>Halo, {{ auth()->user()->name }}. Pantau laporan warga dan kelola perkembangannya.</p></div>
            <a class="button button-forest" href="{{ route('laporan.index') }}">Kelola laporan</a>
        </div>
        <x-statistics :counts="$counts"/>
        <div class="admin-overview" data-reveal>
            <div><span>Total laporan warga</span><strong>{{ $counts->sum() }}</strong></div>
            <div><span>Pengguna terdaftar</span><strong>{{ $userCount }}</strong></div>
            <div><span>Laporan selesai</span><strong>{{ $counts->sum() ? round($counts->get('Selesai', 0) / $counts->sum() * 100) : 0 }}<small>%</small></strong></div>
        </div>
        <section class="report-directory" aria-labelledby="admin-reports-title">
            <div class="directory-heading"><h2 id="admin-reports-title">Laporan masuk terbaru</h2><a class="text-link" href="{{ route('laporan.index') }}">Lihat semua</a></div>
            <div class="admin-report-list">
                @forelse($reports as $laporan)
                    <article class="directory-row">
                        <div class="row-symbol" aria-hidden="true"></div>
                        <div class="row-content"><h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3><p>{{ $laporan->lokasi }}</p><span class="report-author">Oleh {{ $laporan->user?->name ?? 'Laporan lama tanpa akun' }}</span></div>
                        <x-status-badge :status="$laporan->status"/>
                        <a class="button button-outline button-small" href="{{ route('laporan.show', $laporan) }}">Kelola</a>
                    </article>
                @empty
                    <div class="empty-state"><h3>Belum ada laporan masuk.</h3><p>Laporan yang dikirim pengguna akan ditampilkan di sini.</p></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

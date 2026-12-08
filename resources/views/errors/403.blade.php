@extends('layouts.app')
@section('title', 'Akses dibatasi — Lapor Sampah')
@section('content')
    <div class="container app-page">
        <section class="empty-state form-panel">
            <p class="eyebrow">AKSES DIBATASI</p>
            <h1>Halaman ini memerlukan izin akses.</h1>
            <p>Kamu dapat melihat dan mengelola laporan yang tersedia untuk akunmu.</p>
            <a class="button button-forest" href="{{ route('laporan.index') }}">Buka laporan saya</a>
        </section>
    </div>
@endsection

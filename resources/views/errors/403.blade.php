@extends('layouts.app')
@section('title', __('Akses dibatasi').' - Lapor Sampah')
@section('content')
    <div class="container app-page">
        <section class="empty-state form-panel">
            <p class="eyebrow">{{ __('AKSES DIBATASI') }}</p>
            <h1>{{ __('Halaman ini memerlukan izin akses.') }}</h1>
            <p>{{ __('Kamu dapat melihat dan mengelola laporan yang tersedia untuk akunmu.') }}</p>
            <a class="button button-forest" href="{{ route('laporan.index') }}">{{ __('Buka laporan saya') }}</a>
        </section>
    </div>
@endsection

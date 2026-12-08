@extends('layouts.app')
@section('title', 'Edit laporan ? Lapor Sampah')
@section('content')
    <div class="container app-page">
        <nav class="breadcrumbs" aria-label="Jejak halaman"><a href="{{ route('laporan.index') }}">Daftar laporan</a><span aria-hidden="true">/</span><a href="{{ route('laporan.show', $laporan) }}">Detail laporan</a><span aria-hidden="true">/</span><span aria-current="page">Edit</span></nav>
        <div class="form-page-grid">
            <aside class="form-introduction" data-reveal>
                <p class="eyebrow">LENGKAPI INFORMASINYA</p><h1>Laporan yang jelas.<br>Penanganan lebih terarah.</h1>
                <p>Perbaiki judul, lokasi, atau keterangan agar kondisi di lapangan tergambarkan dengan baik.</p>
                <div class="help-card"><h2>Status laporan saat ini</h2><x-status-badge :status="$laporan->status"/><p>Perubahan status tersedia di halaman detail laporan.</p></div>
            </aside>
            <section class="form-panel" aria-labelledby="edit-title" data-reveal>
                <div class="form-panel-heading"><h2 id="edit-title">Edit laporan</h2><p>Periksa kembali informasi sebelum menyimpan.</p></div>
                <form method="POST" action="{{ route('laporan.update', $laporan) }}" data-prevent-double>
                    @csrf
                    @method('PUT')
                    @include('laporan._form')
                    <div class="form-actions">
                        <a href="{{ route('laporan.show', $laporan) }}" class="button button-outline">Batal</a>
                        <button class="button button-forest" type="submit" data-loading-text="Menyimpan?">Simpan perubahan</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

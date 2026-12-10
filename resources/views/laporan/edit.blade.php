@extends('layouts.app')
@section('title', __('Edit laporan').' - Lapor Sampah')
@section('content')
    <div class="container app-page feature-page report-editor">
        <nav class="breadcrumbs" aria-label="{{ __('Jejak halaman') }}"><a href="{{ route('laporan.index') }}">{{ __('Daftar laporan') }}</a><span aria-hidden="true">/</span><a href="{{ route('laporan.show', $laporan) }}">{{ __('Detail laporan') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('Edit') }}</span></nav>
        <div class="form-page-grid">
            <aside class="form-introduction editor-introduction" data-reveal>
                <span class="editor-symbol"><x-icon name="report"/></span>
                <p class="eyebrow">{{ __('LENGKAPI INFORMASINYA') }}</p><h1>{{ __('Laporan yang jelas.') }}<br>{{ __('Penanganan lebih terarah.') }}</h1>
                <p>{{ __('Perbaiki judul, lokasi, atau keterangan agar kondisi di lapangan tergambarkan dengan baik.') }}</p>
                <div class="help-card"><h2>{{ __('Status laporan saat ini') }}</h2><x-status-badge :status="$laporan->status"/><p>{{ __('Perubahan status tersedia di halaman detail laporan.') }}</p></div>
            </aside>
            <section class="form-panel" aria-labelledby="edit-title" data-reveal>
                <div class="form-panel-heading feature-panel-heading"><span class="settings-section-icon"><x-icon name="report"/></span><div><h2 id="edit-title">{{ __('Edit laporan') }}</h2><p>{{ __('Periksa kembali informasi sebelum menyimpan.') }}</p></div></div>
                <form method="POST" action="{{ route('laporan.update', $laporan) }}" enctype="multipart/form-data" data-prevent-double data-report-editor>
                    @csrf
                    @method('PUT')
                    @include('laporan._form')
                    <div class="form-actions">
                        <a href="{{ route('laporan.show', $laporan) }}" class="button button-outline">{{ __('Batal') }}</a>
                        <button class="button button-forest" type="submit" data-loading-text="{{ __('Menyimpan...') }}">{{ __('Simpan perubahan') }}<x-icon name="check"/></button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection

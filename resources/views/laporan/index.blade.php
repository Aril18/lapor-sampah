@extends('layouts.app')
@section('title', 'Daftar laporan ? Lapor Sampah')
@section('content')
    <div class="container app-page">
        <div class="page-heading" data-reveal>
            <div><p class="eyebrow">PANTAU LINGKUNGAN</p><h1>{{ auth()->user()->is_admin ? 'Daftar laporan' : 'Laporan saya' }}</h1><p>Setiap kondisi tercatat. Setiap perkembangan bisa dipantau.</p></div>
            <a class="button button-forest" href="{{ route('laporan.create') }}">Buat laporan</a>
        </div>

        <x-statistics :counts="$counts"/>

        <section class="report-directory" aria-labelledby="directory-title">
            <div class="directory-heading">
                <h2 id="directory-title">{{ auth()->user()->is_admin ? 'Laporan warga' : 'Laporan yang kamu kirim' }}</h2>
                <span>{{ $laporans->total() }} laporan{{ ($search !== '' || $status !== '') ? ' ditemukan' : '' }}</span>
            </div>

            <form class="filter-bar" method="GET" action="{{ route('laporan.index') }}" role="search">
                <div class="filter-search">
                    <label for="q">Cari laporan</label>
                    <input id="q" name="q" type="search" maxlength="255" value="{{ $search }}" placeholder="Cari judul, lokasi, atau keterangan">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach(['Baru', 'Ditangani', 'Selesai'] as $label)
                            <option value="{{ $label }}" @selected($status === $label)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort">Urutkan</label>
                    <select id="sort" name="sort">
                        <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                        <option value="terlama" @selected($sort === 'terlama')>Terlama</option>
                        <option value="diperbarui" @selected($sort === 'diperbarui')>Terakhir diperbarui</option>
                    </select>
                </div>
                <button class="button button-forest" type="submit">Terapkan</button>
            </form>

            @if($errors->any())
                <p class="notice notice-error" role="alert">{{ $errors->first() }}</p>
            @endif

            @if($search !== '' || $status !== '' || $sort !== 'terbaru')
                <div class="filter-summary">
                    <span>Filter aktif @if($search !== '') ? ?{{ $search }}? @endif @if($status !== '') ? {{ $status }} @endif</span>
                    <a class="text-link" href="{{ route('laporan.index') }}">Reset filter</a>
                </div>
            @endif

            @forelse($laporans as $laporan)
                <article class="directory-row">
                    <div class="row-symbol" aria-hidden="true"></div>
                    <div class="row-content">
                        <h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3>
                        <p>{{ $laporan->lokasi }}</p>
                        <time datetime="{{ $laporan->created_at->toIso8601String() }}">Dilaporkan {{ $laporan->created_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}</time>
                    </div>
                    <x-status-badge :status="$laporan->status"/>
                    <a href="{{ route('laporan.show', $laporan) }}" class="button button-outline button-small" aria-label="Detail {{ $laporan->judul }}">Lihat detail</a>
                </article>
            @empty
                <div class="empty-state">
                    <span class="empty-symbol" aria-hidden="true"></span>
                    @if($search !== '' || $status !== '')
                        <h3>Belum ada yang cocok.</h3>
                        <p>Coba kata kunci lain atau tampilkan kembali semua status.</p>
                        <a href="{{ route('laporan.index') }}" class="button button-outline">Tampilkan semua laporan</a>
                    @elseif($laporans->total() > 0)
                        <h3>Halaman ini belum berisi laporan.</h3>
                        <p>Kembali ke awal daftar untuk melihat laporan yang tersedia.</p>
                        <a href="{{ route('laporan.index') }}" class="button button-outline">Kembali ke daftar</a>
                    @else
                        <h3>Lingkunganmu menunggu kepedulianmu.</h3>
                        <p>Daftar ini akan terisi setelah laporan pertama dikirim.</p>
                        <a href="{{ route('laporan.create') }}" class="button button-forest">Buat laporan pertama</a>
                    @endif
                </div>
            @endforelse

            @if($laporans->hasPages())
                <nav class="pagination" aria-label="Halaman daftar laporan">
                    <span>Halaman {{ $laporans->currentPage() }} dari {{ $laporans->lastPage() }}</span>
                    <div class="button-group">
                        @if($laporans->previousPageUrl())
                            <a class="button button-outline button-small" rel="prev" href="{{ $laporans->previousPageUrl() }}">Sebelumnya</a>
                        @endif
                        @if($laporans->hasMorePages())
                            <a class="button button-outline button-small" rel="next" href="{{ $laporans->nextPageUrl() }}">Berikutnya</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
@endsection

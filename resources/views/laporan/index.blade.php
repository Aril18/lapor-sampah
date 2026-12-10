@extends('layouts.app')
@section('title', __('Daftar laporan').' - Lapor Sampah')
@section('content')
    <div class="container app-page report-workspace">
        @if(!auth()->user()->is_admin)
            <section class="member-welcome" data-reveal>
                <div class="member-welcome-copy">
                    <p class="eyebrow light">{{ __('PANTAU LINGKUNGAN') }}</p>
                    <h1>{{ __('Laporan saya') }}</h1>
                    <p>{{ __('Setiap kondisi tercatat. Setiap perkembangan bisa dipantau.') }}</p>
                    <a class="button button-lime" href="{{ route('laporan.create') }}">{{ __('Buat laporan') }}<x-icon name="plus"/></a>
                </div>
                <div class="member-welcome-visual" aria-hidden="true">
                    <img src="{{ asset('images/banjar.jpg') }}" alt="" width="1774" height="887">
                    <span class="member-visual-stamp"><x-icon name="leaf"/></span>
                </div>
            </section>
        @else
            <div class="page-heading" data-reveal>
                <div><p class="eyebrow">{{ __('PANTAU LINGKUNGAN') }}</p><h1>{{ __('Daftar laporan') }}</h1><p>{{ __('Setiap kondisi tercatat. Setiap perkembangan bisa dipantau.') }}</p></div>
                <a class="button button-forest" href="{{ route('laporan.create') }}">{{ __('Buat laporan') }}<x-icon name="plus"/></a>
            </div>
        @endif

        <x-statistics :counts="$counts"/>

        <section class="report-directory" aria-labelledby="directory-title">
            <div class="directory-heading">
                <h2 id="directory-title">{{ __(auth()->user()->is_admin ? 'Laporan warga' : 'Laporan yang kamu kirim') }}</h2>
                <span>{{ __(($search !== '' || $status !== '') ? ':count laporan ditemukan' : ':count laporan', ['count' => $laporans->total()]) }}</span>
            </div>

            <form class="filter-bar" method="GET" action="{{ route('laporan.index') }}" role="search">
                <div class="filter-search">
                    <label for="q">{{ __('Cari laporan') }}</label>
                    <input id="q" name="q" type="search" maxlength="255" value="{{ $search }}" placeholder="{{ __('Cari judul, lokasi, atau keterangan') }}">
                </div>
                <div>
                    <label for="status">{{ __('Status') }}</label>
                    <select id="status" name="status">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach(['Baru', 'Ditangani', 'Selesai'] as $label)
                            <option value="{{ $label }}" @selected($status === $label)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort">{{ __('Urutkan') }}</label>
                    <select id="sort" name="sort">
                        <option value="terbaru" @selected($sort === 'terbaru')>{{ __('Terbaru') }}</option>
                        <option value="terlama" @selected($sort === 'terlama')>{{ __('Terlama') }}</option>
                        <option value="diperbarui" @selected($sort === 'diperbarui')>{{ __('Terakhir diperbarui') }}</option>
                    </select>
                </div>
                <button class="button button-forest" type="submit">{{ __('Terapkan') }}</button>
            </form>

            @if($errors->any())
                <p class="notice notice-error" role="alert">{{ $errors->first() }}</p>
            @endif

            @if($search !== '' || $status !== '' || $sort !== 'terbaru')
                <div class="filter-summary">
                    <span>{{ __('Filter aktif') }} @if($search !== '') / {{ $search }} @endif @if($status !== '') / {{ __($status) }} @endif</span>
                    <a class="text-link" href="{{ route('laporan.index') }}">{{ __('Reset filter') }}</a>
                </div>
            @endif

            @forelse($laporans as $laporan)
                <article class="directory-row">
                    <div class="report-row-icon @if($laporan->photo_path) has-evidence @endif">@if($laporan->photo_path)<img src="{{ $laporan->photoUrl() }}" alt="" loading="lazy">@else<x-icon name="pin"/>@endif</div>
                    <div class="row-content">
                        <h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3>
                        <p>{{ $laporan->lokasi }}</p>
                        <time datetime="{{ $laporan->created_at->toIso8601String() }}">{{ __('Dilaporkan') }} {{ $laporan->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y') }}</time>
                    </div>
                    <x-status-badge :status="$laporan->status"/>
                    <a href="{{ route('laporan.show', $laporan) }}" class="button button-outline button-small" aria-label="{{ __('Detail :title', ['title' => $laporan->judul]) }}">{{ __('Lihat detail') }}<x-icon name="arrow-up-right"/></a>
                </article>
            @empty
                <div class="empty-state">
                    <span class="empty-symbol" aria-hidden="true"></span>
                    @if($search !== '' || $status !== '')
                        <h3>{{ __('Belum ada yang cocok.') }}</h3>
                        <p>{{ __('Coba kata kunci lain atau tampilkan kembali semua status.') }}</p>
                        <a href="{{ route('laporan.index') }}" class="button button-outline">{{ __('Tampilkan semua laporan') }}</a>
                    @elseif($laporans->total() > 0)
                        <h3>{{ __('Halaman ini belum berisi laporan.') }}</h3>
                        <p>{{ __('Kembali ke awal daftar untuk melihat laporan yang tersedia.') }}</p>
                        <a href="{{ route('laporan.index') }}" class="button button-outline">{{ __('Kembali ke daftar') }}</a>
                    @else
                        <h3>{{ __('Lingkunganmu menunggu kepedulianmu.') }}</h3>
                        <p>{{ __('Daftar ini akan terisi setelah laporan pertama dikirim.') }}</p>
                        <a href="{{ route('laporan.create') }}" class="button button-forest">{{ __('Buat laporan pertama') }}</a>
                    @endif
                </div>
            @endforelse

            @if($laporans->hasPages())
                <nav class="pagination" aria-label="{{ __('Halaman daftar laporan') }}">
                    <span>{{ __('Halaman :current dari :last', ['current' => $laporans->currentPage(), 'last' => $laporans->lastPage()]) }}</span>
                    <div class="button-group">
                        @if($laporans->previousPageUrl())
                            <a class="button button-outline button-small" rel="prev" href="{{ $laporans->previousPageUrl() }}">{{ __('Sebelumnya') }}</a>
                        @endif
                        @if($laporans->hasMorePages())
                            <a class="button button-outline button-small" rel="next" href="{{ $laporans->nextPageUrl() }}">{{ __('Berikutnya') }}</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
@endsection

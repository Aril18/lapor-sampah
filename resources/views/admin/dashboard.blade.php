@extends('layouts.app')
@section('title', __('Dashboard admin').' - Lapor Sampah')
@section('content')
    @php
        $total = $counts->sum();
        $completed = $counts->get('Selesai', 0);
        $completionRate = $total ? (int) round($completed / $total * 100) : 0;
    @endphp
    <div class="container app-page admin-dashboard">
        <div class="page-heading admin-welcome" data-reveal>
            <div>
                <p class="eyebrow">{{ __('PANTAU. TANGANI. SELESAIKAN.') }}</p>
                <h1>{{ __('Dashboard admin') }}</h1>
                <p>{{ __('Halo, :name. Pantau laporan warga dan kelola perkembangannya.', ['name' => auth()->user()->name]) }}</p>
            </div>
            <a class="button button-lime" href="{{ route('laporan.index') }}">{{ __('Kelola laporan') }}<x-icon name="arrow-up-right"/></a>
            <span class="admin-welcome-emblem" aria-hidden="true"><x-icon name="leaf"/></span>
        </div>

        <section class="admin-metrics" aria-label="{{ __('Ringkasan pengelolaan') }}" data-reveal>
            <div><span class="admin-metric-icon"><x-icon name="report"/></span><span>{{ __('Total laporan warga') }}</span><strong>{{ $total }}</strong><small>{{ __('Seluruh laporan yang tercatat') }}</small></div>
            <div><span class="admin-metric-icon"><x-icon name="users"/></span><span>{{ __('Pengguna terdaftar') }}</span><strong>{{ $userCount }}</strong><small>{{ __('Warga yang ikut berpartisipasi') }}</small></div>
            <div><span class="admin-metric-icon"><x-icon name="activity"/></span><span>{{ __('Tingkat penyelesaian') }}</span><strong>{{ $completionRate }}<small>%</small></strong><small>{{ __(':count laporan selesai', ['count' => $completed]) }}</small></div>
        </section>

        <x-statistics :counts="$counts"/>

        <div class="admin-dashboard-grid">
            <section class="admin-card admin-queue" aria-labelledby="queue-title" data-reveal>
                <div class="admin-card-heading">
                    <div><p class="eyebrow">{{ __('PRIORITAS HARI INI') }}</p><h2 id="queue-title">{{ __('Antrean penanganan') }}</h2></div>
                    <span class="admin-count-pill">{{ __(':count aktif', ['count' => $counts->get('Baru', 0) + $counts->get('Ditangani', 0)]) }}</span>
                </div>
                <p class="admin-card-description">{{ __('Laporan baru didahulukan, dengan laporan terlama di urutan atas.') }}</p>
                @forelse($queue as $laporan)
                    <article class="admin-queue-item">
                        <div>
                            <span class="admin-report-number">#{{ str_pad($laporan->id, 4, '0', STR_PAD_LEFT) }}</span>
                            <h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3>
                            <p class="report-location">{{ $laporan->lokasi }}</p>
                            <span class="report-author">{{ __('Oleh') }} {{ $laporan->user?->name ?? __('Laporan lama tanpa akun') }}</span>
                        </div>
                        <div class="admin-queue-actions">
                            <x-status-badge :status="$laporan->status"/>
                            <a class="text-link" href="{{ route('laporan.show', $laporan) }}">{{ __('Tinjau laporan') }} <span aria-hidden="true">&nearr;</span></a>
                        </div>
                    </article>
                @empty
                    <div class="empty-state admin-queue-empty">
                        <span class="empty-symbol" aria-hidden="true"></span>
                        <h3>{{ __('Antrean sedang kosong.') }}</h3>
                        <p>{{ __('Laporan berstatus Baru dan Ditangani akan muncul di sini.') }}</p>
                    </div>
                @endforelse
                <a class="admin-card-footer" href="{{ route('laporan.index') }}">{{ __('Buka seluruh laporan') }} <span aria-hidden="true">&rarr;</span></a>
            </section>

            <section class="admin-card admin-distribution" aria-labelledby="distribution-title" data-reveal>
                <p class="eyebrow">{{ __('GAMBARAN KESELURUHAN') }}</p>
                <h2 id="distribution-title">{{ __('Ringkasan penanganan') }}</h2>
                <div class="admin-completion-ring" style="--completion: {{ $completionRate }}%" aria-hidden="true">
                    <div><strong>{{ $completionRate }}<small>%</small></strong><span>{{ __('Selesai') }}</span></div>
                </div>
                <p class="admin-completion-caption">{{ __(':done dari :total laporan telah selesai.', ['done' => $completed, 'total' => $total]) }}</p>
                <div class="admin-distribution-list">
                    @foreach(['Baru', 'Ditangani', 'Selesai'] as $status)
                        <div>
                            <div class="admin-distribution-label"><x-status-badge :status="$status"/><strong>{{ $counts->get($status, 0) }}</strong></div>
                            <div class="admin-progress-track" aria-hidden="true"><span class="progress-{{ $loop->index }}" style="width: {{ $total ? $counts->get($status, 0) / $total * 100 : 0 }}%"></span></div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="report-directory admin-recent" data-reveal aria-labelledby="admin-reports-title">
            <div class="directory-heading"><h2 id="admin-reports-title">{{ __('Laporan masuk terbaru') }}</h2><a class="text-link" href="{{ route('laporan.index') }}">{{ __('Lihat semua') }}</a></div>
            <div class="admin-report-list">
                @forelse($reports as $laporan)
                    <article class="directory-row">
                        <div class="report-row-icon"><x-icon name="report"/></div>
                        <div class="row-content"><h3><a href="{{ route('laporan.show', $laporan) }}">{{ $laporan->judul }}</a></h3><p>{{ $laporan->lokasi }}</p><span class="report-author">{{ __('Oleh') }} {{ $laporan->user?->name ?? __('Laporan lama tanpa akun') }}</span></div>
                        <x-status-badge :status="$laporan->status"/>
                        <a class="button button-outline button-small" href="{{ route('laporan.show', $laporan) }}">{{ __('Kelola') }}</a>
                    </article>
                @empty
                    <div class="empty-state"><h3>{{ __('Belum ada laporan masuk.') }}</h3><p>{{ __('Laporan yang dikirim pengguna akan ditampilkan di sini.') }}</p></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

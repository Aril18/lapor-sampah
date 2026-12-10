@extends('layouts.app')
@section('title', $laporan->judul.' - Lapor Sampah')
@section('content')
    @php
        $statuses = ['Baru', 'Ditangani', 'Selesai'];
        $currentStep = array_search($laporan->status, $statuses, true);
        $nextStatus = ['Baru' => 'Ditangani', 'Ditangani' => 'Selesai'][$laporan->status] ?? null;
    @endphp
    <div class="container app-page feature-page report-details">
        <nav class="breadcrumbs" aria-label="{{ __('Jejak halaman') }}"><a href="{{ route('laporan.index') }}">{{ __('Daftar laporan') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('Detail laporan') }}</span></nav>
        <div class="detail-grid">
            <article class="detail-panel" data-reveal>
                <div class="detail-top"><span class="eyebrow">{{ __('LAPORAN') }} #{{ str_pad($laporan->id, 4, '0', STR_PAD_LEFT) }}</span><x-status-badge :status="$laporan->status"/></div>
                <h1>{{ $laporan->judul }}</h1>
                <dl class="report-metadata">
                    @if(auth()->user()->is_admin)<div><dt>{{ __('Dikirim oleh') }}</dt><dd>{{ $laporan->user?->name ?? __('Laporan lama tanpa akun') }}</dd></div>@endif
                    <div><dt>{{ __('Lokasi') }}</dt><dd>{{ $laporan->lokasi }}</dd></div>
                    <div><dt>{{ __('Dilaporkan') }}</dt><dd><time datetime="{{ $laporan->created_at->toIso8601String() }}">{{ $laporan->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</time></dd></div>
                    <div><dt>{{ __('Terakhir diperbarui') }}</dt><dd><time datetime="{{ $laporan->updated_at->toIso8601String() }}">{{ $laporan->updated_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</time></dd></div>
                </dl>
                <section class="report-evidence" aria-labelledby="evidence-title">
                    <h2 id="evidence-title" class="detail-section-title"><x-icon name="camera"/>{{ __('Foto bukti sampah') }}</h2>
                    @if($laporan->photo_path)
                        <figure>
                            <a href="{{ $laporan->photoUrl() }}" target="_blank" rel="noopener noreferrer"><img src="{{ $laporan->photoUrl() }}" alt="{{ __('Foto bukti untuk :title', ['title' => $laporan->judul]) }}" loading="lazy"></a>
                            <figcaption><a class="text-link" href="{{ $laporan->photoUrl() }}" target="_blank" rel="noopener noreferrer">{{ __('Buka foto di tab baru') }}<x-icon name="arrow-up-right"/></a></figcaption>
                        </figure>
                    @else
                        <p class="evidence-empty">{{ __('Belum ada foto bukti pada laporan ini.') }}</p>
                    @endif
                </section>
                <div class="detail-description"><h2>{{ __('Kondisi yang dilaporkan') }}</h2><p>{{ $laporan->deskripsi }}</p></div>
                <section class="report-map-panel" aria-labelledby="map-title">
                    <h2 id="map-title" class="detail-section-title"><x-icon name="pin"/>{{ __('Titik lokasi sampah') }}</h2>
                    @if($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="report-map" data-report-map data-latitude="{{ $laporan->latitude }}" data-longitude="{{ $laporan->longitude }}" aria-label="{{ __('Titik lokasi laporan pada peta') }}"></div>
                        <p class="map-feedback" data-map-feedback role="status">{{ __('Titik yang dipilih pelapor.') }}</p>
                        <div class="map-detail-footer">
                            <span>{{ $laporan->latitude }}, {{ $laporan->longitude }}</span>
                            <a class="text-link" href="https://www.openstreetmap.org/?mlat={{ $laporan->latitude }}&amp;mlon={{ $laporan->longitude }}#map=17/{{ $laporan->latitude }}/{{ $laporan->longitude }}" target="_blank" rel="noopener noreferrer">{{ __('Buka peta di tab baru') }}</a>
                        </div>
                    @else
                        <p class="map-empty">{{ __('Titik peta belum ditambahkan. Gunakan alamat dan patokan lokasi yang tertera pada laporan.') }}</p>
                    @endif
                </section>
                @if(auth()->user()->can('update', $laporan) || auth()->user()->can('delete', $laporan))
                <div class="detail-actions">@can('update', $laporan)<a class="button button-outline" href="{{ route('laporan.edit', $laporan) }}">{{ __('Edit laporan') }}</a>@endcan @can('delete', $laporan)<button type="button" class="danger-link" data-dialog-open="hapus-laporan">{{ __('Hapus laporan') }}</button>@endcan</div>
                @endif
            </article>
            <aside class="status-panel" aria-labelledby="progress-title" data-reveal>
                <span class="settings-section-icon"><x-icon name="activity"/></span><p class="eyebrow">{{ __('PERKEMBANGAN') }}</p><h2 id="progress-title">{{ __('Status penanganan') }}</h2>
                <ol class="progress-list">
                    @foreach($statuses as $step => $status)
                        <li class="{{ $currentStep !== false && $step <= $currentStep ? 'step-reached' : '' }}" @if($status === $laporan->status) aria-current="step" @endif>
                            <span class="progress-dot" aria-hidden="true"></span>
                            <div><strong>{{ __($status) }}</strong><p>{{ __(['Laporan sudah tercatat.', 'Penanganan sedang berlangsung.', 'Penanganan telah selesai.'][$step]) }}</p></div>
                        </li>
                    @endforeach
                </ol>
                @if($nextStatus)
                    @can('updateStatus', $laporan)
                    <form method="POST" action="{{ route('laporan.update-status', $laporan) }}" data-prevent-double>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $nextStatus }}">
                        <input type="hidden" name="return_to" value="detail">
                        <button class="button button-forest button-full" type="submit" data-loading-text="{{ __('Memperbarui...') }}">{{ __('Tandai :status', ['status' => __($nextStatus)]) }}</button>
                    </form>
                    @else
                        <p class="completion-note">{{ __('Admin akan memperbarui status saat laporan ditangani.') }}</p>
                    @endcan
                @else
                    <p class="completion-note">{{ __($laporan->status === 'Selesai' ? 'Terima kasih sudah ikut menjaga lingkungan.' : 'Status laporan dapat diperiksa kembali oleh pengelola.') }}</p>
                @endif
            </aside>
        </div>
    </div>

    @can('delete', $laporan)
    <dialog id="hapus-laporan" class="confirmation-dialog" aria-labelledby="delete-title">
        <form method="POST" action="{{ route('laporan.destroy', $laporan) }}" data-prevent-double>
            @csrf
            @method('DELETE')
            <h2 id="delete-title">{{ __('Hapus laporan ini?') }}</h2>
            <p>{{ __('Laporan :title akan dihapus dari daftar. Tindakan ini menghapus data laporan.', ['title' => $laporan->judul]) }}</p>
            <div class="form-actions"><button type="button" class="button button-outline" data-dialog-close>{{ __('Batal') }}</button><button class="button button-danger" type="submit" data-loading-text="{{ __('Menghapus...') }}">{{ __('Ya, hapus laporan') }}</button></div>
        </form>
    </dialog>
    @endcan
@endsection

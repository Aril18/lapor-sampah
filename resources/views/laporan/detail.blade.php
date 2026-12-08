@extends('layouts.app')
@section('title', $laporan->judul.' ? Lapor Sampah')
@section('content')
    @php
        $statuses = ['Baru', 'Ditangani', 'Selesai'];
        $currentStep = array_search($laporan->status, $statuses, true);
        $nextStatus = ['Baru' => 'Ditangani', 'Ditangani' => 'Selesai'][$laporan->status] ?? null;
    @endphp
    <div class="container app-page">
        <nav class="breadcrumbs" aria-label="Jejak halaman"><a href="{{ route('laporan.index') }}">Daftar laporan</a><span aria-hidden="true">/</span><span aria-current="page">Detail laporan</span></nav>
        <div class="detail-grid">
            <article class="detail-panel" data-reveal>
                <div class="detail-top"><span class="eyebrow">LAPORAN #{{ str_pad($laporan->id, 4, '0', STR_PAD_LEFT) }}</span><x-status-badge :status="$laporan->status"/></div>
                <h1>{{ $laporan->judul }}</h1>
                <dl class="report-metadata">
                    @if(auth()->user()->is_admin)<div><dt>Dikirim oleh</dt><dd>{{ $laporan->user?->name ?? 'Laporan lama tanpa akun' }}</dd></div>@endif
                    <div><dt>Lokasi</dt><dd>{{ $laporan->lokasi }}</dd></div>
                    <div><dt>Dilaporkan</dt><dd><time datetime="{{ $laporan->created_at->toIso8601String() }}">{{ $laporan->created_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i') }}</time></dd></div>
                    <div><dt>Terakhir diperbarui</dt><dd><time datetime="{{ $laporan->updated_at->toIso8601String() }}">{{ $laporan->updated_at->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i') }}</time></dd></div>
                </dl>
                <div class="detail-description"><h2>Kondisi yang dilaporkan</h2><p>{{ $laporan->deskripsi }}</p></div>
                @if(auth()->user()->can('update', $laporan) || auth()->user()->can('delete', $laporan))
                <div class="detail-actions">@can('update', $laporan)<a class="button button-outline" href="{{ route('laporan.edit', $laporan) }}">Edit laporan</a>@endcan @can('delete', $laporan)<button type="button" class="danger-link" data-dialog-open="hapus-laporan">Hapus laporan</button>@endcan</div>
                @endif
            </article>
            <aside class="status-panel" aria-labelledby="progress-title" data-reveal>
                <p class="eyebrow">PERKEMBANGAN</p><h2 id="progress-title">Status penanganan</h2>
                <ol class="progress-list">
                    @foreach($statuses as $step => $status)
                        <li class="{{ $currentStep !== false && $step <= $currentStep ? 'step-reached' : '' }}" @if($status === $laporan->status) aria-current="step" @endif>
                            <span class="progress-dot" aria-hidden="true"></span>
                            <div><strong>{{ $status }}</strong><p>{{ ['Laporan sudah tercatat.', 'Penanganan sedang berlangsung.', 'Penanganan telah selesai.'][$step] }}</p></div>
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
                        <button class="button button-forest button-full" type="submit" data-loading-text="Memperbarui?">Tandai {{ $nextStatus }}</button>
                    </form>
                    @else
                        <p class="completion-note">Admin akan memperbarui status saat laporan ditangani.</p>
                    @endcan
                @else
                    <p class="completion-note">{{ $laporan->status === 'Selesai' ? 'Terima kasih sudah ikut menjaga lingkungan.' : 'Status laporan dapat diperiksa kembali oleh pengelola.' }}</p>
                @endif
            </aside>
        </div>
    </div>

    @can('delete', $laporan)
    <dialog id="hapus-laporan" class="confirmation-dialog" aria-labelledby="delete-title">
        <form method="POST" action="{{ route('laporan.destroy', $laporan) }}" data-prevent-double>
            @csrf
            @method('DELETE')
            <h2 id="delete-title">Hapus laporan ini?</h2>
            <p>Laporan ?{{ $laporan->judul }}? akan dihapus dari daftar. Tindakan ini menghapus data laporan.</p>
            <div class="form-actions"><button type="button" class="button button-outline" data-dialog-close>Batal</button><button class="button button-danger" type="submit" data-loading-text="Menghapus?">Ya, hapus laporan</button></div>
        </form>
    </dialog>
    @endcan
@endsection

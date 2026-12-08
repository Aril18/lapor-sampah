@props(['counts'])
@php
    $statuses = [
        'Baru' => ['new', 'Menunggu penanganan'],
        'Ditangani' => ['progress', 'Dalam proses penanganan'],
        'Selesai' => ['done', 'Penanganan telah selesai'],
    ];
@endphp
<div class="statistics-grid" aria-label="Ringkasan status laporan">
    @foreach($statuses as $label => [$variant, $description])
        <a class="stat-card stat-{{ $variant }} {{ request('status') === $label ? 'is-selected' : '' }}" href="{{ route('laporan.index', ['status' => $label]) }}" data-reveal>
            <span class="stat-label"><span class="stat-dot" aria-hidden="true"></span>{{ $label }}</span>
            <strong class="stat-number">{{ number_format($counts->get($label, 0), 0, ',', '.') }}</strong>
            <span class="stat-description">{{ $description }}</span>
        </a>
    @endforeach
</div>

@props(['counts'])
@php
    $statuses = [
        'Baru' => ['new', 'Menunggu penanganan'],
        'Ditangani' => ['progress', 'Dalam proses penanganan'],
        'Selesai' => ['done', 'Penanganan telah selesai'],
    ];
@endphp
<div class="statistics-grid" aria-label="{{ __('Ringkasan status laporan') }}">
    @foreach($statuses as $label => [$variant, $description])
        <a class="stat-card stat-{{ $variant }} {{ request('status') === $label ? 'is-selected' : '' }}" href="{{ route('laporan.index', ['status' => $label]) }}" data-reveal>
            <span class="stat-label"><span class="stat-icon"><x-icon :name="['new' => 'report', 'progress' => 'clock', 'done' => 'check'][$variant]"/></span>{{ __($label) }}</span>
            <strong class="stat-number">{{ number_format($counts->get($label, 0), 0, app()->getLocale() === 'id' ? ',' : '.', app()->getLocale() === 'id' ? '.' : ',') }}</strong>
            <span class="stat-description">{{ __($description) }}</span>
        </a>
    @endforeach
</div>

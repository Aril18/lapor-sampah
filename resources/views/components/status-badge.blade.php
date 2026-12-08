@props(['status'])
@php
    $variant = ['Baru' => 'new', 'Ditangani' => 'progress', 'Selesai' => 'done'][$status] ?? 'neutral';
@endphp
<span class="status-badge status-{{ $variant }}"><span aria-hidden="true"></span>{{ __($status) }}</span>

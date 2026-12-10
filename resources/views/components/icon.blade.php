@props(['name' => 'leaf'])
@php
    $icons = [
        'leaf' => ['M20 4c-9-1-15 2-15 8a6 6 0 0 0 6 6c6 0 9-6 9-14Z', 'M4 21 15 10'],
        'arrow-right' => ['M4 12h16m-6-6 6 6-6 6'],
        'arrow-up-right' => ['M6 18 18 6M6 6h12v12'],
        'arrow-down' => ['M12 4v16m-6-6 6 6 6-6'],
        'plus' => ['M12 5v14M5 12h14'],
        'report' => ['M8 4H5v17h14V4h-3', 'M8 2h8v5H8z', 'M8 12h8m-8 4h5'],
        'pin' => ['M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z', 'M14.5 10a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z'],
        'clock' => ['M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z', 'M12 6v6l4 2'],
        'check' => ['M5 12 10 17 20 7'],
        'activity' => ['M3 12h4l3-8 4 16 3-8h4'],
        'grid' => ['M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        'list' => ['M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
        'users' => ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87', 'M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm4-3.87a4 4 0 0 1 0 7.75'],
        'settings' => ['M4 6h4m4 0h8M4 12h9m4 0h3M4 18h2m4 0h10', 'M8 3v6m5 0v6M6 15v6'],
        'logout' => ['M9 4H4v16h5m6-13 5 5-5 5m-6-5h11'],
        'search' => ['M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Zm-2 5 6 6'],
        'spark' => ['m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z'],
        'globe' => ['M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM2 12h20', 'M12 2c5 5 5 15 0 20-5-5-5-15 0-20Z'],
        'camera' => ['M3 6h4l2-3h6l2 3h4v15H3Z', 'M16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes->class(['ui-icon']) }}>
    @foreach($icons[$name] ?? $icons['leaf'] as $path)<path d="{{ $path }}"/>@endforeach
</svg>

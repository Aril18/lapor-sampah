<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Laporkan sampah di lingkungan sekitarmu dan pantau penanganannya sampai selesai.') }}">
    @include('layouts.partials.transitions')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/react.jsx'])
    @inertiaHead
</head>
<body class="{{ request()->routeIs('beranda') ? 'is-home' : (auth()->user()?->is_admin ? 'is-admin' : 'is-app') }} react-app">
    @inertia
    <noscript><p class="container notice notice-error">{{ __('Aktifkan JavaScript untuk menggunakan halaman ini.') }}</p></noscript>
</body>
</html>

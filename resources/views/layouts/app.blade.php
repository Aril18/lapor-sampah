<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Laporkan sampah di lingkungan sekitarmu dan pantau penanganannya sampai selesai.') }}">
    <title>@yield('title', 'Lapor Sampah')</title>
    @include('layouts.partials.transitions')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $adminWorkspace = auth()->check() && auth()->user()->is_admin && !request()->routeIs('beranda');
@endphp
<body class="{{ $adminWorkspace ? 'is-admin' : (request()->routeIs('beranda') ? 'is-home' : 'is-app') }}" @auth data-account-id="{{ auth()->id() }}" data-account-version="{{ auth()->user()->profileVersion() }}" @endauth>
    <div class="navigation-progress" aria-hidden="true"><span></span></div>
    <a href="#konten" class="skip-link">{{ __('Langsung ke isi halaman') }}</a>
    @if($adminWorkspace)
        <div class="admin-workspace" data-admin-workspace>
            @include('layouts.partials.admin-sidebar')
            <div class="admin-main">
    @endif
    @if($adminWorkspace)
        @include('layouts.partials.admin-header')
    @else
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('beranda') }}" aria-label="{{ __('Lapor Sampah, Beranda') }}">
                <span class="brand-mark" aria-hidden="true">ls<span>.</span></span>
                <span>Lapor Sampah</span>
            </a>
            <button class="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false" data-menu-toggle>{{ __('Menu') }}</button>
            <nav id="site-navigation" class="site-navigation" aria-label="{{ __('Navigasi utama') }}">
                <a href="{{ route('beranda') }}" @if(request()->routeIs('beranda')) aria-current="page" @endif>{{ __('Beranda') }}</a>
                @auth
                    <a href="{{ route('laporan.index') }}" @if(request()->routeIs('laporan.index', 'laporan.show', 'laporan.edit')) aria-current="page" @endif>{{ __(auth()->user()->is_admin ? 'Daftar laporan' : 'Laporan saya') }}</a>
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>{{ __('Admin') }}</a>
                    @endif
                    <a href="{{ route('laporan.create') }}" class="button button-lime nav-create" @if(request()->routeIs('laporan.create')) aria-current="page" @endif>{{ __('Buat laporan') }}</a>
                    <x-account-link/>
                    <form action="{{ route('logout') }}" method="POST" class="logout-form">@csrf<button class="button button-ghost button-small" type="submit">{{ __('Keluar') }}</button></form>
                @else
                    <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="button button-lime" @if(request()->routeIs('register')) aria-current="page" @endif>{{ __('Daftar akun') }}</a>
                @endauth
            </nav>
        </div>
    </header>
    @endif

    <main id="konten" tabindex="-1" class="page-enter">
        @if(session('success'))
            <div class="container flash-container"><p class="notice notice-success" role="status">{{ session('success') }}</p></div>
        @endif
        @if($errors->has('status'))
            <div class="container flash-container"><p class="notice notice-error" role="alert">{{ $errors->first('status') }}</p></div>
        @endif
        @yield('content')
    </main>

    @if($adminWorkspace)
        <footer class="admin-footer"><span>Lapor Sampah</span><span>{{ __('Ruang pengelola') }}</span></footer>
            </div>
        </div>
    @else
    <footer class="site-footer">
        <div class="container footer-inner">
            <a href="{{ route('beranda') }}" class="footer-brand">Lapor Sampah<span>.</span></a>
            <p>{{ __('Lingkungan yang bersih dimulai dari kepedulian kita.') }}</p>
            <a href="{{ route('laporan.create') }}">{{ __('Laporkan sampah') }}</a>
        </div>
    </footer>
    @endif
    @php
        $clientTranslations = [];
        foreach ([
            'Profil tersimpan',
            'Perubahan belum disimpan',
            'Foto maksimal 2 MB.',
            'Gunakan foto JPG, PNG, atau WebP.',
            'Browser belum mendukung lokasi perangkat. Pilih titik langsung pada peta.',
            'Foto dipilih: :filename',
            'Gunakan lokasi saya',
            'Izin lokasi belum diberikan. Kamu bisa memilih titik langsung pada peta.',
            'Izinkan akses lokasi jika browser menampilkan pertanyaan.',
            'Lokasi belum ditemukan. Pilih titik langsung pada peta.',
            'Lokasi perangkat belum bisa ditentukan. Pilih titik pada peta.',
            'Lokasi sampah yang dipilih pelapor',
            'Lokasi sampah; geser untuk menyesuaikan',
            'Mencari lokasi...',
            'Pencarian lokasi terlalu lama. Coba lagi atau pilih titik pada peta.',
            'Perbesar peta',
            'Perkecil peta',
            'Perkiraan lokasi perangkat, ketelitian sekitar :accuracy meter. Sesuaikan pin ke tempat sampah ditemukan.',
            'Peta belum bisa dimuat. Koordinat dan alamat tetap dapat digunakan untuk menjelaskan lokasi.',
            'Pilih titik pada peta atau lengkapi lintang dan bujur.',
            'Sebagian peta belum termuat. Periksa koneksi internet atau gunakan koordinat dan alamat lokasi.',
            'Sembunyikan',
            'Tampilkan',
            'Titik dipilih. Geser pin atau klik peta untuk menyesuaikan lokasi sampah.',
        ] as $key) {
            $clientTranslations[$key] = __($key);
        }
    @endphp
    <script type="application/json" id="client-translations">@json($clientTranslations)</script>
</body>
</html>

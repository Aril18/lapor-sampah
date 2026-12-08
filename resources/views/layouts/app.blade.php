<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Laporkan sampah di lingkungan sekitarmu dan pantau penanganannya sampai selesai.">
    <title>@yield('title', 'Lapor Sampah')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ request()->routeIs('beranda') ? 'is-home' : 'is-app' }}">
    <a href="#konten" class="skip-link">Langsung ke isi halaman</a>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('beranda') }}" aria-label="Lapor Sampah, Beranda">
                <span class="brand-mark" aria-hidden="true">ls<span>.</span></span>
                <span>Lapor Sampah</span>
            </a>
            <button class="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false" data-menu-toggle>Menu</button>
            <nav id="site-navigation" class="site-navigation" aria-label="Navigasi utama">
                <a href="{{ route('beranda') }}" @if(request()->routeIs('beranda')) aria-current="page" @endif>Beranda</a>
                @auth
                    <a href="{{ route('laporan.index') }}" @if(request()->routeIs('laporan.index', 'laporan.show', 'laporan.edit')) aria-current="page" @endif>{{ auth()->user()->is_admin ? 'Daftar laporan' : 'Laporan saya' }}</a>
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Admin</a>
                    @endif
                    <a href="{{ route('laporan.create') }}" class="button button-lime nav-create" @if(request()->routeIs('laporan.create')) aria-current="page" @endif>Buat laporan</a>
                    <span class="nav-account">{{ auth()->user()->is_admin ? 'Admin' : 'Pengguna' }} &middot; {{ \Illuminate\Support\Str::limit(auth()->user()->name, 16) }}</span>
                    <form action="{{ route('logout') }}" method="POST" class="logout-form">@csrf<button class="button button-ghost button-small" type="submit">Keluar</button></form>
                @else
                    <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                    <a href="{{ route('register') }}" class="button button-lime" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar akun</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="konten" tabindex="-1" class="page-enter">
        @if(session('success'))
            <div class="container flash-container"><p class="notice notice-success" role="status">{{ session('success') }}</p></div>
        @endif
        @if($errors->has('status'))
            <div class="container flash-container"><p class="notice notice-error" role="alert">{{ $errors->first('status') }}</p></div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <a href="{{ route('beranda') }}" class="footer-brand">Lapor Sampah<span>.</span></a>
            <p>Lingkungan yang bersih dimulai dari kepedulian kita.</p>
            <a href="{{ route('laporan.create') }}">Laporkan sampah</a>
        </div>
    </footer>
</body>
</html>

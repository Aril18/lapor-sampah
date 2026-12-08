<aside class="admin-sidebar" aria-label="{{ __('Panel admin') }}">
    <a class="brand admin-brand" href="{{ route('admin.dashboard') }}">
        <span class="brand-mark" aria-hidden="true">ls<span>.</span></span>
        <span>Lapor Sampah<small>{{ __('Panel admin') }}</small></span>
    </a>
    <p class="admin-nav-caption">{{ __('PENGELOLAAN') }}</p>
    <nav id="site-navigation" class="admin-navigation" aria-label="{{ __('Navigasi admin') }}">
        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <span class="admin-nav-icon"><x-icon name="grid"/></span>{{ __('Dashboard admin') }}
        </a>
        <a href="{{ route('laporan.index') }}" @if(request()->routeIs('laporan.index') && !request('status')) aria-current="page" @endif>
            <span class="admin-nav-icon"><x-icon name="list"/></span>{{ __('Semua laporan') }}
        </a>
        @foreach(['Baru', 'Ditangani', 'Selesai'] as $status)
            <a class="admin-status-link" href="{{ route('laporan.index', ['status' => $status]) }}" @if(request()->routeIs('laporan.index') && request('status') === $status) aria-current="page" @endif>
                <span class="admin-status-dot dot-{{ $loop->index }}" aria-hidden="true"></span>{{ __($status) }}
            </a>
        @endforeach
        <div class="admin-nav-divider"></div>
        <a href="{{ route('laporan.create') }}" @if(request()->routeIs('laporan.create')) aria-current="page" @endif>
            <span class="admin-nav-icon"><x-icon name="plus"/></span>{{ __('Buat laporan') }}
        </a>
        <a href="{{ route('settings.edit') }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
            <span class="admin-nav-icon"><x-icon name="settings"/></span>{{ __('Pengaturan akun') }}
        </a>
        <form action="{{ route('logout') }}" method="POST" class="logout-form admin-logout">
            @csrf
            <button type="submit"><span class="admin-nav-icon"><x-icon name="logout"/></span>{{ __('Keluar') }}</button>
        </form>
    </nav>
    <div class="admin-sidebar-note">
        <span class="admin-live-dot" aria-hidden="true"></span>
        <div><strong>{{ __('Ruang pengelola') }}</strong><p>{{ __('Kelola laporan untuk lingkungan yang lebih baik.') }}</p></div>
    </div>
</aside>

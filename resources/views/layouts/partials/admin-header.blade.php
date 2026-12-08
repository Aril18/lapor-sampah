<header class="site-header admin-header">
    <div class="admin-header-inner">
        <div class="admin-header-title"><span>{{ __('RUANG PENGELOLA') }}</span><strong>{{ __('Panel admin') }}</strong></div>
        <div class="admin-header-actions">
            <a href="{{ route('beranda') }}" class="admin-public-link">{{ __('Buka situs') }} <span aria-hidden="true">↗</span></a>
            <x-account-link/>
            <button class="menu-toggle" type="button" aria-controls="site-navigation" aria-expanded="false" data-menu-toggle>{{ __('Menu') }}</button>
        </div>
    </div>
</header>

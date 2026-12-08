<a class="account-link" href="{{ route('settings.edit') }}" aria-label="{{ __('Pengaturan akun') }}" title="{{ __('Pengaturan akun') }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
    <span class="profile-avatar avatar-nav">
        @if(auth()->user()->avatar_path)
            <img src="{{ route('settings.avatar', ['v' => auth()->user()->updated_at->timestamp]) }}" alt="">
        @else
            <span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
        @endif
    </span>
    <span class="account-name">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 16) }}<small>{{ __('Pengaturan') }}</small></span>
</a>

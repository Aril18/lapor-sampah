@extends('layouts.app')
@section('title', __('Pengaturan akun').' - Lapor Sampah')
@section('content')
    <div class="container app-page account-settings" data-settings-page data-active-tab="{{ $errors->preferences->any() ? 'bahasa' : session('settings_tab', 'profil') }}">
        <div class="page-heading feature-heading" data-reveal>
            <div class="feature-title-group">
                <span class="feature-heading-icon"><x-icon name="settings"/></span>
                <div>
                    <p class="eyebrow">{{ __('RUANG PRIBADIMU') }}</p>
                    <h1>{{ __('Pengaturan akun') }}</h1>
                    <p>{{ __('Kelola identitas profil dan bahasa yang nyaman untukmu.') }}</p>
                </div>
            </div>
            <div class="feature-heading-actions" data-profile-action>
                <span class="save-state" data-profile-state role="status">{{ __('Profil tersimpan') }}</span>
                <button form="profile-form" class="button button-forest" type="submit" data-loading-text="{{ __('Menyimpan profil...') }}"><x-icon name="check"/>{{ __('Simpan profil') }}</button>
            </div>
        </div>

        <div class="settings-grid">
            <aside class="profile-summary" data-reveal>
                <div class="profile-cover" aria-hidden="true"><x-icon name="leaf"/></div>
                <div class="profile-summary-content">
                    <div class="profile-avatar avatar-large">
                        @if($user->avatar_path)
                            <img src="{{ $user->avatarUrl() }}" alt="{{ __('Foto profil :name', ['name' => $user->name]) }}">
                        @else
                            <span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <h2>{{ $user->name }}</h2>
                    <p class="profile-email">{{ $user->email }}</p>
                    <span class="profile-role">{{ __($user->is_admin ? 'Admin' : 'Pengguna') }}</span>
                    @if($user->bio)<p class="profile-bio">{{ $user->bio }}</p>@endif
                    <dl class="profile-meta">
                        <div><dt><x-icon name="clock"/>{{ __('Bergabung') }}</dt><dd>{{ $user->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y') }}</dd></div>
                        <div><dt><x-icon name="report"/>{{ __('Laporan yang kamu kirim') }}</dt><dd>{{ $reportCount }}</dd></div>
                    </dl>
                    <nav class="settings-links" data-settings-tabs aria-label="{{ __('Bagian pengaturan') }}">
                        <a id="profile-tab" href="#profil" data-settings-tab="profil"><x-icon name="users"/><span>{{ __('Profil saya') }}</span><x-icon name="arrow-right"/></a>
                        <a id="language-tab" href="#bahasa" data-settings-tab="bahasa"><x-icon name="globe"/><span>{{ __('Bahasa tampilan') }}</span><x-icon name="arrow-right"/></a>
                    </nav>
                </div>
            </aside>

            <div class="settings-sections">
                <section id="profil" class="form-panel settings-panel" aria-labelledby="profile-title">
                    <div class="form-panel-heading settings-panel-heading">
                        <span class="settings-section-icon"><x-icon name="users"/></span>
                        <div><h2 id="profile-title">{{ __('Profil saya') }}</h2><p>{{ __('Lengkapi nama, foto, dan cerita singkat tentang dirimu.') }}</p></div>
                    </div>
                    @if($errors->profile->any())
                        <div class="notice notice-error" role="alert">
                            <strong>{{ __('Ada isian yang perlu diperiksa.') }}</strong>
                            <ul>@foreach($errors->profile->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form id="profile-form" method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data" data-prevent-double data-profile-form data-profile-dirty="{{ $errors->profile->any() ? 'true' : 'false' }}">
                        @csrf
                        @method('PATCH')
                        <div class="profile-photo-editor">
                            <div class="profile-avatar avatar-preview">
                                <img data-avatar-preview data-original-src="{{ $user->avatarUrl() ?? '' }}" @if($user->avatar_path) src="{{ $user->avatarUrl() }}" @else hidden @endif alt="{{ __('Pratinjau foto profil') }}">
                                <span data-avatar-fallback @if($user->avatar_path) hidden @endif aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                            </div>
                            <div class="profile-photo-controls">
                                <strong class="profile-photo-title">{{ __('Foto profil') }}</strong>
                                <input id="avatar" name="avatar" type="file" class="visually-hidden avatar-input" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-hint avatar-save-hint" @error('avatar', 'profile') aria-invalid="true" @enderror>
                                <label for="avatar" class="button button-outline button-small"><x-icon name="camera"/>{{ __('Pilih foto profil') }}</label>
                                <p id="avatar-hint" class="field-hint">{{ __('JPG, PNG, atau WebP. Maksimal 2 MB.') }}</p>
                                <p id="avatar-save-hint" class="field-hint">{{ __('Pilih foto lalu tekan Simpan profil untuk menerapkannya.') }}</p>
                                <p class="field-hint selected-photo" data-selected-file role="status"></p>
                                <p class="field-error" data-avatar-error role="alert" hidden></p>
                                @error('avatar', 'profile')<p class="field-error">{{ $message }}</p>@enderror
                                @if($user->avatar_path)
                                    <label class="checkbox-field avatar-remove"><input type="checkbox" name="remove_avatar" value="1" @checked(old('remove_avatar'))>{{ __('Hapus foto saat disimpan') }}</label>
                                @endif
                            </div>
                        </div>

                        <div class="profile-input-grid">
                            <div class="form-field">
                                <label for="name">{{ __('Nama') }}</label>
                                <input id="name" name="name" required maxlength="255" autocomplete="name" value="{{ old('name', $user->name) }}" @error('name', 'profile') aria-invalid="true" aria-describedby="name-error" @enderror>
                                @error('name', 'profile')<p id="name-error" class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="form-field">
                                <label for="email">{{ __('Email') }}</label>
                                <input id="email" name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email', $user->email) }}" data-current-email="{{ $user->email }}" @error('email', 'profile') aria-invalid="true" aria-describedby="email-error" @enderror>
                                @error('email', 'profile')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="form-field password-confirmation" data-email-password>
                            <label for="current_password">{{ __('Password saat ini') }}</label>
                            <div class="password-field">
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password" aria-describedby="current-password-hint" @error('current_password', 'profile') aria-invalid="true" @enderror>
                                <button type="button" class="password-toggle" data-password-toggle="current_password" aria-controls="current_password" aria-pressed="false">{{ __('Tampilkan') }}</button>
                            </div>
                            <p id="current-password-hint" class="field-hint">{{ __('Perlu diisi saat mengganti alamat email.') }}</p>
                            @error('current_password', 'profile')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="bio">{{ __('Tentang saya') }}<span class="required-label">{{ __('Opsional') }}</span></label>
                            <textarea id="bio" name="bio" rows="4" maxlength="500" placeholder="{{ __('Contoh: Warga Banjar Abian yang peduli kebersihan lingkungan.') }}">{{ old('bio', $user->bio) }}</textarea>
                            <p class="field-hint">{{ __('Maksimal 500 karakter.') }}</p>
                            @error('bio', 'profile')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-actions profile-form-footer">
                            <p><x-icon name="check"/>{{ __('Perubahan diterapkan setelah disimpan.') }}</p>
                            <button class="button button-forest" type="submit" data-loading-text="{{ __('Menyimpan profil...') }}">{{ __('Simpan profil') }}<x-icon name="arrow-right"/></button>
                        </div>
                    </form>
                </section>

                <section id="bahasa" class="form-panel settings-panel" aria-labelledby="language-title">
                    <div class="form-panel-heading settings-panel-heading">
                        <span class="settings-section-icon"><x-icon name="globe"/></span>
                        <div><h2 id="language-title">{{ __('Bahasa tampilan') }}</h2><p>{{ __('Pilihan ini disimpan untuk akunmu dan digunakan saat masuk kembali.') }}</p></div>
                    </div>
                    @if($errors->preferences->any())<p class="notice notice-error" role="alert">{{ $errors->preferences->first() }}</p>@endif
                    <form method="POST" action="{{ route('settings.language') }}" data-prevent-double>
                        @csrf
                        @method('PATCH')
                        <div class="language-introduction"><x-icon name="globe"/><p>{{ __('Kelola identitas profil dan bahasa yang nyaman untukmu.') }}</p></div>
                        <div class="form-field">
                            <label for="locale">{{ __('Bahasa') }}</label>
                            <select id="locale" name="locale">
                                @foreach(config('locales.supported') as $code => $nativeName)
                                    <option value="{{ $code }}" lang="{{ $code }}" @selected(old('locale', $user->preferred_locale) === $code)>{{ $nativeName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-actions"><button type="submit" class="button button-forest" data-loading-text="{{ __('Menyimpan bahasa...') }}">{{ __('Simpan bahasa') }}<x-icon name="check"/></button></div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection

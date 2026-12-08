@extends('layouts.app')
@section('title', __('Pengaturan akun').' - Lapor Sampah')
@section('content')
    <div class="container app-page">
        <div class="page-heading" data-reveal>
            <div><p class="eyebrow">{{ __('RUANG PRIBADIMU') }}</p><h1>{{ __('Pengaturan akun') }}</h1><p>{{ __('Kelola identitas profil dan bahasa yang nyaman untukmu.') }}</p></div>
        </div>
        <div class="settings-grid">
            <aside class="profile-summary" data-reveal>
                <div class="profile-avatar avatar-large">
                    @if($user->avatar_path)
                        <img src="{{ route('settings.avatar', ['v' => $user->updated_at->timestamp]) }}" alt="{{ __('Foto profil :name', ['name' => $user->name]) }}">
                    @else
                        <span aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
                <h2>{{ $user->name }}</h2>
                <p class="profile-email">{{ $user->email }}</p>
                <span class="profile-role">{{ __($user->is_admin ? 'Admin' : 'Pengguna') }}</span>
                @if($user->bio)<p class="profile-bio">{{ $user->bio }}</p>@endif
                <dl class="profile-meta">
                    <div><dt>{{ __('Bergabung') }}</dt><dd>{{ $user->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y') }}</dd></div>
                    <div><dt>{{ __('Laporan yang kamu kirim') }}</dt><dd>{{ $reportCount }}</dd></div>
                </dl>
                <nav class="settings-links" aria-label="{{ __('Bagian pengaturan') }}"><a href="#profil">{{ __('Profil saya') }}</a><a href="#bahasa">{{ __('Bahasa tampilan') }}</a></nav>
            </aside>
            <div class="settings-sections">
                <section id="profil" class="form-panel" aria-labelledby="profile-title" data-reveal>
                    <div class="form-panel-heading"><h2 id="profile-title">{{ __('Profil saya') }}</h2><p>{{ __('Lengkapi nama, foto, dan cerita singkat tentang dirimu.') }}</p></div>
                    @if($errors->profile->any())
                        <div class="notice notice-error" role="alert"><ul>@foreach($errors->profile->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
                    @endif
                    <form method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data" data-prevent-double data-profile-form>
                        @csrf
                        @method('PATCH')
                        <div class="profile-photo-editor">
                            <div class="profile-avatar avatar-preview">
                                <img data-avatar-preview data-original-src="{{ $user->avatar_path ? route('settings.avatar', ['v' => $user->updated_at->timestamp]) : '' }}" @if($user->avatar_path) src="{{ route('settings.avatar', ['v' => $user->updated_at->timestamp]) }}" @else hidden @endif alt="{{ __('Pratinjau foto profil') }}">
                                <span data-avatar-fallback @if($user->avatar_path) hidden @endif aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                            </div>
                            <div>
                                <input id="avatar" name="avatar" type="file" class="visually-hidden avatar-input" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-hint">
                                <label for="avatar" class="button button-outline button-small">{{ __('Pilih foto profil') }}</label>
                                <p id="avatar-hint" class="field-hint">{{ __('JPG, PNG, atau WebP. Maksimal 2 MB.') }}</p>
                                <p class="field-hint" data-selected-file role="status"></p>
                                @if($user->avatar_path)<label class="checkbox-field avatar-remove"><input type="checkbox" name="remove_avatar" value="1" @checked(old('remove_avatar'))>{{ __('Hapus foto saat disimpan') }}</label>@endif
                            </div>
                        </div>
                        <div class="form-field"><label for="name">{{ __('Nama') }}</label><input id="name" name="name" required maxlength="255" autocomplete="name" value="{{ old('name', $user->name) }}" @error('name', 'profile') aria-invalid="true" @enderror></div>
                        <div class="form-field"><label for="email">{{ __('Email') }}</label><input id="email" name="email" type="email" required maxlength="255" autocomplete="email" value="{{ old('email', $user->email) }}" data-current-email="{{ $user->email }}" @error('email', 'profile') aria-invalid="true" @enderror></div>
                        <div class="form-field"><label for="current_password">{{ __('Password saat ini') }}</label><div class="password-field"><input id="current_password" name="current_password" type="password" autocomplete="current-password" aria-describedby="current-password-hint"><button type="button" class="password-toggle" data-password-toggle="current_password" aria-controls="current_password" aria-pressed="false">{{ __('Tampilkan') }}</button></div><p id="current-password-hint" class="field-hint">{{ __('Perlu diisi saat mengganti alamat email.') }}</p></div>
                        <div class="form-field"><label for="bio">{{ __('Tentang saya') }}<span class="required-label">{{ __('Opsional') }}</span></label><textarea id="bio" name="bio" rows="3" maxlength="500" placeholder="{{ __('Contoh: Warga Banjar Abian yang peduli kebersihan lingkungan.') }}">{{ old('bio', $user->bio) }}</textarea><p class="field-hint">{{ __('Maksimal 500 karakter.') }}</p></div>
                        <div class="form-actions"><button class="button button-forest" type="submit" data-loading-text="{{ __('Menyimpan profil...') }}">{{ __('Simpan profil') }}</button></div>
                    </form>
                </section>
                <section id="bahasa" class="form-panel" aria-labelledby="language-title" data-reveal>
                    <div class="form-panel-heading"><h2 id="language-title">{{ __('Bahasa tampilan') }}</h2><p>{{ __('Pilihan ini disimpan untuk akunmu dan digunakan saat masuk kembali.') }}</p></div>
                    @if($errors->preferences->any())<p class="notice notice-error" role="alert">{{ $errors->preferences->first() }}</p>@endif
                    <form method="POST" action="{{ route('settings.language') }}" data-prevent-double>
                        @csrf
                        @method('PATCH')
                        <div class="form-field">
                            <label for="locale">{{ __('Bahasa') }}</label>
                            <select id="locale" name="locale">
                                @foreach(config('locales.supported') as $code => $nativeName)
                                    <option value="{{ $code }}" lang="{{ $code }}" @selected(old('locale', $user->preferred_locale) === $code)>{{ $nativeName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-actions"><button type="submit" class="button button-forest" data-loading-text="{{ __('Menyimpan bahasa...') }}">{{ __('Simpan bahasa') }}</button></div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection

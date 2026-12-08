@extends('auth.shell')
@section('title', 'Masuk - Lapor Sampah')
@section('auth-form')
    <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
    <h2 id="auth-title">Masuk ke akunmu.</h2>
    <p class="auth-description">Gunakan email dan password untuk melanjutkan.</p>
    @if($errors->any())
        <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('login.store') }}" data-prevent-double>
        @csrf
        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@email.com" @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-password-toggle="password" aria-controls="password" aria-pressed="false">Tampilkan</button>
            </div>
        </div>
        <label class="checkbox-field"><input type="checkbox" name="remember" value="1" @checked(old('remember'))>Ingat saya di perangkat ini</label>
        <button type="submit" class="button button-forest button-full" data-loading-text="Memeriksa akun...">Masuk</button>
    </form>
    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pengguna</a></p>
@endsection

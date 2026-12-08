@extends('auth.shell')
@section('title', 'Daftar akun - Lapor Sampah')
@section('auth-form')
    <p class="eyebrow">MULAI DARI KEPEDULIANMU</p>
    <h2 id="auth-title">Buat akun pengguna.</h2>
    <p class="auth-description">Daftar untuk mengirim dan memantau laporanmu sendiri.</p>
    @if($errors->any())
        <div class="notice notice-error" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('register.store') }}" data-prevent-double>
        @csrf
        <div class="form-field">
            <label for="name">Nama</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="Nama lengkap" @error('name') aria-invalid="true" @enderror>
        </div>
        <div class="form-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@email.com" @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="form-field">
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint">
                <button type="button" class="password-toggle" data-password-toggle="password" aria-controls="password" aria-pressed="false">Tampilkan</button>
            </div>
            <p id="password-hint" class="field-hint">Gunakan minimal 8 karakter.</p>
        </div>
        <div class="form-field">
            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <button class="button button-forest button-full auth-submit" type="submit" data-loading-text="Membuat akun...">Daftar dan mulai melapor</button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection

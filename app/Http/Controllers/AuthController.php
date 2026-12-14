<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuthController extends Controller
{
    public function login(): InertiaResponse
    {
        return Inertia::render('Auth/Login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], ['required' => __(':attribute perlu diisi.'), 'email.email' => __('Masukkan alamat email yang valid.')]);
        $email = Str::lower($input['email']);
        $key = 'login:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak percobaan. Coba lagi dalam :seconds detik.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Pencarian ini juga menerima email akun lama yang memakai huruf besar.
        $storedEmail = User::query()->whereRaw('LOWER(email) = ?', [$email])->value('email') ?? $email;

        if (! Auth::attempt(['email' => $storedEmail, 'password' => $input['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('Email atau password belum sesuai.')]);
        }

        RateLimiter::clear($key);
        if ($request->user()->isStaff() && ! $request->user()->collectionStaff->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => __('Akun petugas dinonaktifkan. Hubungi admin.')]);
        }
        $request->session()->regenerate();

        $redirect = $request->user()->isStaff() ? to_route('worker.index')
            : redirect()->intended(route($request->user()->is_admin ? 'admin.dashboard' : 'laporan.index'));

        Inertia::clearHistory();
        return $redirect;
    }

    public function register(): InertiaResponse
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'required' => __(':attribute perlu diisi.'),
            'email.email' => __('Masukkan alamat email yang valid.'),
            'max' => __(':attribute maksimal :max karakter.'),
            'password.min' => __('Password minimal 8 karakter.'),
            'password.confirmed' => __('Konfirmasi password belum sama.'),
        ], ['name' => __('Nama'), 'email' => __('Email'), 'password' => __('Password')]);
        $email = Str::lower($input['email']);

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('Email ini sudah terdaftar. Silakan masuk.')]);
        }

        $user = new User;
        $user->name = $input['name'];
        $user->email = $email;
        $user->password = $input['password'];
        $user->is_admin = false;
        $user->preferred_locale = app()->getLocale();
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('Email ini sudah terdaftar. Silakan masuk.')]);
        }
        Auth::login($user);
        $request->session()->regenerate();

        $request->session()->flash('success', __('Akun berhasil dibuat. Selamat datang, :name.', ['name' => $user->name]));

        Inertia::clearHistory();
        return to_route('laporan.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $locale = app()->getLocale();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);
        Inertia::clearHistory();

        return to_route('beranda');
    }
}

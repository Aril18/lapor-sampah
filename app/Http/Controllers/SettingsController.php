<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SettingsController extends Controller
{
    public function edit(Request $request): InertiaResponse
    {
        $user = $request->user();
        return Inertia::render('Settings/Edit', [
            'profile' => [
                'name' => $user->name, 'email' => $user->email, 'bio' => $user->bio,
                'avatarUrl' => $user->avatarUrl(), 'locale' => $user->preferred_locale,
                'joinedLabel' => $user->created_at->timezone('Asia/Makassar')->locale(app()->getLocale())->translatedFormat('d M Y'),
            ],
            'languages' => config('locales.supported'),
            'activeTab' => $request->session()->get('settings_tab', 'profil'),
            'reportCount' => $request->user()->laporans()->count(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $requestedEmail = $request->input('email');
        $emailChanged = is_string($requestedEmail) && Str::lower(trim($requestedEmail)) !== Str::lower($user->email);
        $input = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'current_password' => $emailChanged ? ['required', 'string', 'current_password'] : ['exclude'],
        ], [], [
            'name' => __('Nama'), 'email' => __('Email'), 'bio' => __('Tentang saya'),
            'avatar' => __('Foto profil'), 'current_password' => __('Password saat ini'),
        ]);
        $email = Str::lower($input['email']);
        if (User::query()->where('id', '!=', $user->id)->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('Email ini sudah digunakan akun lain.')])->errorBag('profile');
        }

        $newAvatarPath = null;
        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'local');
            if ($newAvatarPath === false) {
                throw ValidationException::withMessages(['avatar' => __('Foto belum bisa disimpan. Coba lagi.')])->errorBag('profile');
            }
        }

        try {
            $oldAvatarPath = DB::transaction(function () use ($user, $input, $email, $request, $newAvatarPath) {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);
                $oldPath = $account->avatar_path;
                $account->name = $input['name'];
                if ($account->email !== $email) {
                    $account->email = $email;
                    $account->email_verified_at = null;
                }
                $account->bio = $input['bio'] ?? null;
                if ($newAvatarPath !== null) {
                    $account->avatar_path = $newAvatarPath;
                } elseif ($request->boolean('remove_avatar')) {
                    $account->avatar_path = null;
                }
                $account->save();

                return $oldPath !== $account->avatar_path ? $oldPath : null;
            }, 3);
        } catch (Throwable $exception) {
            if ($newAvatarPath !== null) {
                Storage::disk('local')->delete($newAvatarPath);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => __('Email ini sudah digunakan akun lain.')])->errorBag('profile');
            }
            throw $exception;
        }

        if ($oldAvatarPath !== null) {
            Storage::disk('local')->delete($oldAvatarPath);
        }

        $user->refresh();

        return to_route('settings.edit')->with('success', __('Profil berhasil diperbarui.'));
    }

    public function updateLanguage(Request $request): RedirectResponse
    {
        $input = $request->validateWithBag('preferences', [
            'locale' => ['required', Rule::in(array_keys(config('locales.supported')))],
        ]);
        $user = $request->user();
        $user->preferred_locale = $input['locale'];
        $user->save();
        $request->session()->put('locale', $input['locale']);
        App::setLocale($input['locale']);

        return to_route('settings.edit')->with('success', __('Bahasa berhasil diperbarui.'))->with('settings_tab', 'bahasa');
    }

    public function avatar(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

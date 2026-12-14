<?php

namespace App\Http\Controllers;

use App\Models\CollectionStaff;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CollectionStaffController extends Controller
{
    public function index()
    {
        Gate::authorize('access-admin');
        return Inertia::render('Pickups/Staff', ['staff' => CollectionStaff::query()->with('user')->orderBy('name')->get()->map(fn ($staff) => [
            'id' => $staff->id, 'name' => $staff->name, 'active' => $staff->active,
            'email' => $staff->user?->email, 'accountUrl' => route('staff.account', $staff), 'url' => route('staff.update', $staff),
        ])]);
    }

    public function store(Request $request)
    {
        Gate::authorize('access-admin');
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $staff = new CollectionStaff;
        $staff->name = $data['name'];
        $staff->save();
        return to_route('staff.index')->with('success', __('Petugas berhasil ditambahkan.'));
    }

    public function update(Request $request, CollectionStaff $staff)
    {
        Gate::authorize('access-admin');
        $data = $request->validate(['active' => ['required', 'boolean']]);
        DB::transaction(function () use ($staff, $data) {
            $item = CollectionStaff::query()->lockForUpdate()->findOrFail($staff->id);
            $item->active = $data['active'];
            $item->save();
        }, 3);
        return to_route('staff.index')->with('success', __('Status petugas diperbarui.'));
    }

    public function account(Request $request, CollectionStaff $staff)
    {
        Gate::authorize('access-admin');
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);
        $email = Str::lower($data['email']);
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => __('Email ini sudah digunakan akun lain.')]);
        }
        try {
            DB::transaction(function () use ($staff, $data, $email) {
                $item = CollectionStaff::query()->lockForUpdate()->findOrFail($staff->id);
                if ($item->user_id !== null) throw ValidationException::withMessages(['email' => __('Petugas sudah memiliki akun login.')]);
                $user = new User;
                $user->name = $item->name;
                $user->email = $email;
                $user->password = $data['password'];
                $user->is_admin = false;
                $user->save();
                $item->user_id = $user->id;
                $item->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('Email ini sudah digunakan akun lain.')]);
        }
        return to_route('staff.index')->with('success', __('Akun petugas dibuat. Petugas dapat masuk melalui halaman Masuk.'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CollectionStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CollectionStaffController extends Controller
{
    public function index()
    {
        Gate::authorize('access-admin');
        return Inertia::render('Pickups/Staff', ['staff' => CollectionStaff::query()->orderBy('name')->get()->map(fn ($staff) => ['id' => $staff->id, 'name' => $staff->name, 'active' => $staff->active, 'url' => route('staff.update', $staff)])]);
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
}

<?php

namespace App\Http\Controllers;

use App\Models\ServiceTariff;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TariffController extends Controller
{
    public function edit()
    {
        Gate::authorize('access-admin');
        return Inertia::render('Billing/Tariffs', ['tariffs' => ServiceTariff::current()->values()]);
    }

    public function update(Request $request)
    {
        Gate::authorize('access-admin');
        $rules = array_fill_keys(ServiceTariff::AMOUNTS, ['present', 'nullable', 'integer', 'between:1000,10000000']);
        $data = $request->validate([...$rules, 'note' => ['nullable', 'string', 'max:1000'], 'version' => ['required', 'integer', 'min:0']]);
        try {
            DB::transaction(function () use ($request, $data) {
                $tariff = ServiceTariff::query()->lockForUpdate()->find(1) ?? new ServiceTariff;
                if (($tariff->version ?? 0) !== (int) $data['version']) $this->stale();
                $tariff->id = 1;
                foreach (ServiceTariff::AMOUNTS as $key) $tariff->$key = $data[$key];
                $tariff->note = $data['note'] ?? null;
                $tariff->version = ($tariff->version ?? 0) + 1;
                $tariff->updated_by = $request->user()->id;
                $tariff->save();
            }, 3);
        } catch (UniqueConstraintViolationException) { $this->stale(); }
        return to_route('tariffs.edit')->with('success', __('Acuan tarif berhasil disimpan. Tagihan lama tidak berubah.'));
    }

    private function stale(): never
    {
        throw ValidationException::withMessages(['version' => __('Data telah berubah atau tindakan tidak tersedia. Muat ulang halaman.')]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CollectionStaff;
use App\Models\PickupRequest;
use App\Models\Tagihan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PickupScheduleController extends Controller
{
    public function schedule(Request $request, PickupRequest $pickup)
    {
        Gate::authorize('manage', $pickup);
        $data = $request->validate(['staff_id' => ['required', 'integer', 'exists:collection_staff,id'], 'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i'], 'note' => ['nullable', 'string', 'max:1000'], 'version' => ['required', 'integer', 'min:0']]);
        $time = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['scheduled_at'], 'Asia/Makassar');
        if (! $time->isFuture()) throw ValidationException::withMessages(['scheduled_at' => __('Pilih jadwal setelah waktu sekarang (WITA).')]);
        DB::transaction(function () use ($pickup, $data, $time, $request) {
            $item = PickupRequest::query()->lockForUpdate()->findOrFail($pickup->id);
            if (! in_array($item->status, ['accepted', 'scheduled'], true) || $item->schedule_version !== (int) $data['version']) $this->invalid();
            $this->requirePaid($item);
            $staff = CollectionStaff::query()->lockForUpdate()->findOrFail($data['staff_id']);
            if (! $staff->active) throw ValidationException::withMessages(['staff_id' => __('Pilih petugas yang aktif.')]);
            $utc = $time->utc();
            if (PickupRequest::query()->where('staff_id', $staff->id)->whereKeyNot($item->id)->whereIn('status', ['scheduled', 'collecting'])->where('scheduled_at', $utc)->exists()) {
                throw ValidationException::withMessages(['scheduled_at' => __('Petugas sudah memiliki penjemputan pada waktu tersebut.')]);
            }
            $item->staff_id = $staff->id;
            $item->staff_name = $staff->name;
            $item->scheduled_at = $utc;
            $item->schedule_note = $data['note'] ?? null;
            $item->schedule_version++;
            $item->status = 'scheduled';
            $item->save();
            $item->recordEvent('scheduled', $request->user()->id, ['staff' => $staff->name, 'time' => $time->format('d M Y H:i').' WITA']);
        }, 3);
        return to_route('pickups.show', $pickup)->with('success', __('Jadwal penjemputan disimpan.'));
    }

    public function progress(Request $request, PickupRequest $pickup)
    {
        Gate::authorize('progress', $pickup);
        $data = $request->validate(['status' => ['required', Rule::in(['collecting', 'completed'])], 'note' => [Rule::requiredIf($request->input('status') === 'completed'), 'nullable', 'string', 'max:1000'], 'version' => ['required', 'integer', 'min:1'], 'foto' => ['required_if:status,completed', 'prohibited_unless:status,completed', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $photoPath = $data['status'] === 'completed' ? $request->file('foto')->store('pickup-completion-photos', 'local') : null;
        if ($photoPath === false) throw ValidationException::withMessages(['foto' => __('Foto belum bisa disimpan. Coba lagi.')]);
        try {
            DB::transaction(function () use ($pickup, $request, $data, $photoPath) {
                $item = PickupRequest::query()->lockForUpdate()->findOrFail($pickup->id);
                CollectionStaff::query()->whereKey($item->staff_id)->lockForUpdate()->first();
                $request->user()->unsetRelation('collectionStaff');
                Gate::authorize('progress', $item);
                $expected = $data['status'] === 'collecting' ? 'scheduled' : 'collecting';
                if ($item->status !== $expected || $item->schedule_version !== (int) $data['version']) $this->invalid();
                $this->requirePaid($item);
                if ($data['status'] === 'collecting') {
                    if ($item->scheduled_at->isFuture()) throw ValidationException::withMessages(['workflow' => __('Penjemputan belum memasuki waktu jadwal. Sesuaikan jadwal jika perlu.')]);
                    $item->collected_at = now();
                } else {
                    $item->completed_at = now();
                    $item->completion_note = $data['note'];
                    $item->completion_photo_path = $photoPath;
                }
                $item->status = $data['status'];
                $item->schedule_version++;
                $item->save();
                $item->recordEvent($data['status'], $request->user()->id, ['note' => $data['note'] ?? null, 'operator' => $request->user()->name]);
            }, 3);
        } catch (Throwable $exception) {
            if ($photoPath) Storage::disk('local')->delete($photoPath);
            throw $exception;
        }
        return to_route($request->user()->isStaff() ? 'worker.show' : 'pickups.show', $pickup)->with('success', __('Proses penjemputan diperbarui.'));
    }

    private function requirePaid(PickupRequest $pickup): void
    {
        $invoice = Tagihan::query()->where('pickup_request_id', $pickup->id)->lockForUpdate()->first();
        $payment = $invoice?->paidPayment;
        if (! $invoice || $invoice->status !== 'paid' || ! $payment || $payment->status !== 'paid'
            || $payment->tagihan_id !== $invoice->id || $payment->amount !== $invoice->amount || $invoice->amount !== $pickup->quoted_amount) {
            throw ValidationException::withMessages(['payment' => __('Pembayaran terverifikasi diperlukan sebelum penjemputan diproses.')]);
        }
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['workflow' => __('Data telah berubah atau tindakan tidak tersedia. Muat ulang halaman.')]);
    }
}

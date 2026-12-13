<?php

namespace App\Http\Controllers;

use App\Models\PickupRequest;
use App\Models\Tagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PickupWorkflowController extends Controller
{
    public function quote(Request $request, PickupRequest $pickup)
    {
        Gate::authorize('manage', $pickup);
        $data = $request->validate(['amount' => ['required', 'integer', 'between:1000,10000000'], 'note' => ['required', 'string', 'max:1000'], 'version' => ['required', 'integer', 'min:0']]);
        DB::transaction(function () use ($request, $pickup, $data) {
            $item = PickupRequest::query()->lockForUpdate()->findOrFail($pickup->id);
            if (! in_array($item->status, ['submitted', 'quoted'], true) || $item->quote_version !== (int) $data['version']) $this->stale();
            $item->quoted_amount = $data['amount'];
            $item->quote_note = $data['note'];
            $item->quote_version++;
            $item->quoted_by = $request->user()->id;
            $item->quoted_at = now();
            $item->status = 'quoted';
            $item->save();
            $item->recordEvent('quoted', $request->user()->id, ['amount' => $item->quoted_amount, 'version' => $item->quote_version]);
        }, 3);
        return to_route('pickups.show', $pickup)->with('success', __('Penawaran biaya berhasil dikirim.'));
    }

    public function decide(Request $request, PickupRequest $pickup)
    {
        Gate::authorize('decide', $pickup);
        $data = $request->validate(['decision' => ['required', Rule::in(['accept', 'decline'])], 'version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($pickup, $data, $request) {
            $item = PickupRequest::query()->lockForUpdate()->findOrFail($pickup->id);
            if ($item->status !== 'quoted' || $item->quote_version !== (int) $data['version']) $this->stale();
            if ($data['decision'] === 'decline') {
                $item->status = 'cancelled';
                $item->cancelled_at = now();
            } else {
                $invoice = new Tagihan;
                $invoice->number = 'LS-'.Str::ulid();
                $invoice->user_id = $item->user_id;
                $invoice->created_by = $item->quoted_by;
                $invoice->pickup_request_id = $item->id;
                $invoice->kind = 'pickup';
                $invoice->title = __('Penjemputan').' '.$item->number;
                $invoice->description = $item->quote_note;
                $invoice->amount = $item->quoted_amount;
                $invoice->due_date = today('Asia/Makassar')->addDays(7);
                $invoice->save();
                $item->status = 'accepted';
                $item->accepted_at = now();
            }
            $item->save();
            $item->recordEvent($item->status, $request->user()->id);
        }, 3);
        return to_route('pickups.show', $pickup)->with('success', __('Pilihan biaya berhasil disimpan.'));
    }

    public function cancel(PickupRequest $pickup)
    {
        Gate::authorize('decide', $pickup);
        DB::transaction(function () use ($pickup) {
            $item = PickupRequest::query()->lockForUpdate()->findOrFail($pickup->id);
            if (! in_array($item->status, ['submitted', 'quoted'], true)) $this->stale();
            $item->status = 'cancelled';
            $item->cancelled_at = now();
            $item->save();
            $item->recordEvent('cancelled', auth()->id());
        }, 3);
        return to_route('pickups.show', $pickup)->with('success', __('Pengajuan dibatalkan tanpa tagihan.'));
    }

    private function stale(): never
    {
        throw ValidationException::withMessages(['workflow' => __('Data telah berubah atau tindakan tidak tersedia. Muat ulang halaman.')]);
    }
}

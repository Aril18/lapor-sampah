<?php

namespace App\Http\Controllers;

use App\Models\PickupRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WorkerController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('access-worker');
        $data = $request->validate(['status' => ['nullable', Rule::in(['scheduled', 'collecting', 'completed'])], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = PickupRequest::query()->where('staff_id', $request->user()->collectionStaff->id)
            ->whereIn('status', ['scheduled', 'collecting', 'completed']);
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        if ($data['status'] ?? '') $query->where('status', $data['status']);
        $items = $query->orderByRaw("CASE status WHEN 'collecting' THEN 0 WHEN 'scheduled' THEN 1 ELSE 2 END")
            ->orderBy('scheduled_at')->orderBy('id')->paginate(10)->withQueryString();
        return Inertia::render('Staff/Tasks', [
            'tasks' => ['data' => $items->getCollection()->map(fn ($item) => $this->summary($item)),
                'total' => $items->total(), 'previousUrl' => $items->previousPageUrl(), 'nextUrl' => $items->nextPageUrl()],
            'counts' => collect(['scheduled', 'collecting', 'completed'])->mapWithKeys(fn ($status) => [$status => (int) ($counts[$status] ?? 0)]),
            'filter' => $data['status'] ?? '',
        ]);
    }

    public function show(PickupRequest $pickup)
    {
        Gate::authorize('access-worker');
        Gate::authorize('work', $pickup);
        $invoice = $pickup->invoice;
        $payment = $invoice?->paidPayment;
        $verified = $invoice?->status === 'paid' && $payment?->status === 'paid'
            && $payment->tagihan_id === $invoice->id && $payment->amount === $invoice->amount
            && $invoice->amount === $pickup->quoted_amount;
        return Inertia::render('Staff/Show', ['task' => [
            ...$this->summary($pickup), 'quantity' => $pickup->quantity,
            'description' => $pickup->description, 'recipient' => $pickup->user->name,
            'latitude' => $pickup->latitude, 'longitude' => $pickup->longitude,
            'photoUrl' => $pickup->photo_path ? route('worker.photo', $pickup) : null,
            'completionPhotoUrl' => $pickup->status === 'completed' && $pickup->completion_photo_path ? route('worker.completion-photo', $pickup) : null,
            'scheduleNote' => $pickup->schedule_note, 'completionNote' => $pickup->completion_note,
            'version' => $pickup->schedule_version, 'verified' => $verified,
            'sandbox' => $invoice?->payment_environment === 'sandbox',
            'progressUrl' => route('worker.progress', $pickup),
        ]]);
    }

    public function photo(PickupRequest $pickup)
    {
        Gate::authorize('access-worker');
        Gate::authorize('work', $pickup);
        abort_unless($pickup->photo_path && Storage::disk('local')->exists($pickup->photo_path), 404);
        return Storage::disk('local')->response($pickup->photo_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function summary(PickupRequest $pickup): array
    {
        return ['id' => $pickup->id, 'number' => $pickup->number, 'wasteType' => $pickup->waste_type,
            'status' => $pickup->status, 'location' => $pickup->location,
            'scheduledAt' => $pickup->scheduled_at?->toIso8601String(),
            'detailUrl' => route('worker.show', $pickup)];
    }
}

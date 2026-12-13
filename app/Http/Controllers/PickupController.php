<?php

namespace App\Http\Controllers;

use App\Http\Requests\PickupSubmissionRequest;
use App\Models\PickupRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class PickupController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(PickupRequest::STATUSES)], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = PickupRequest::query()->visibleTo($request->user())->with('user');
        if ($filters['status'] ?? '') $query->where('status', $filters['status']);
        $items = $query->latest('id')->paginate(10)->withQueryString();
        return Inertia::render('Pickups/Index', [
            'items' => ['data' => $items->getCollection()->map(fn ($pickup) => $this->summary($pickup)), 'total' => $items->total(), 'previousUrl' => $items->previousPageUrl(), 'nextUrl' => $items->nextPageUrl()],
            'filters' => ['status' => $filters['status'] ?? ''],
        ]);
    }

    public function create()
    {
        Gate::authorize('create', PickupRequest::class);
        return Inertia::render('Pickups/Create');
    }

    public function store(PickupSubmissionRequest $request)
    {
        $pickup = new PickupRequest;
        foreach (['waste_type', 'quantity', 'location', 'description', 'latitude', 'longitude'] as $field) $pickup->$field = $request->validated($field);
        $pickup->user_id = $request->user()->id;
        $pickup->number = 'PJ-'.Str::ulid();
        $path = $request->file('foto')?->store('pickup-photos', 'local');
        abort_if($path === false, 500);
        $pickup->photo_path = $path;
        try { $pickup->save(); } catch (Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }
        return to_route('pickups.show', $pickup)->with('success', __('Pengajuan penjemputan berhasil dikirim.'));
    }

    public function show(PickupRequest $pickup)
    {
        Gate::authorize('view', $pickup);
        return Inertia::render('Pickups/Show', ['pickup' => [
            ...$this->summary($pickup), 'description' => $pickup->description,
            'latitude' => $pickup->latitude, 'longitude' => $pickup->longitude,
            'photoUrl' => $pickup->photo_path ? route('pickups.photo', $pickup) : null,
            'createdAt' => $pickup->created_at->toIso8601String(),
            'quote' => $pickup->quoted_amount ? ['amount' => $pickup->quoted_amount, 'note' => $pickup->quote_note] : null,
            'quoteVersion' => $pickup->quote_version,
            'quoteUrl' => route('pickups.quote', $pickup), 'decisionUrl' => route('pickups.decide', $pickup),
            'cancelUrl' => route('pickups.cancel', $pickup),
            'invoice' => $pickup->invoice ? ['amount' => $pickup->invoice->amount, 'status' => $pickup->invoice->status, 'url' => route('billing.show', $pickup->invoice)] : null,
        ]]);
    }

    public function photo(PickupRequest $pickup)
    {
        Gate::authorize('view', $pickup);
        abort_unless($pickup->photo_path && Storage::disk('local')->exists($pickup->photo_path), 404);
        return Storage::disk('local')->response($pickup->photo_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function summary(PickupRequest $pickup): array
    {
        return ['id' => $pickup->id, 'number' => $pickup->number, 'wasteType' => $pickup->waste_type,
            'quantity' => $pickup->quantity, 'location' => $pickup->location, 'status' => $pickup->status,
            'recipient' => $pickup->user->name, 'detailUrl' => route('pickups.show', $pickup)];
    }
}

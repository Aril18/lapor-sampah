<?php

namespace App\Http\Controllers;

use App\Http\Requests\TagihanRequest;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\MidtransGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TagihanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(Tagihan::STATUSES)], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = Tagihan::query()->visibleTo($request->user());
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') $query->where(function ($query) use ($search) {
            $query->where('number', 'like', '%'.$search.'%')->orWhere('title', 'like', '%'.$search.'%');
        });
        if ($filters['status'] ?? '') $query->where('status', $filters['status']);
        $invoices = $query->with('user')->latest('id')->paginate(10)->withQueryString();
        return Inertia::render('Billing/Index', [
            'invoices' => [
                'data' => $invoices->getCollection()->map(fn (Tagihan $invoice) => $this->summary($invoice)),
                'total' => $invoices->total(), 'currentPage' => $invoices->currentPage(), 'lastPage' => $invoices->lastPage(),
                'previousUrl' => $invoices->previousPageUrl(), 'nextUrl' => $invoices->nextPageUrl(),
            ],
            'counts' => collect(Tagihan::STATUSES)->mapWithKeys(fn ($status) => [$status => (int) $counts->get($status, 0)]),
            'filters' => ['q' => $search, 'status' => $filters['status'] ?? ''],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Tagihan::class);
        return Inertia::render('Billing/Create', [
            'recipients' => User::query()->where('is_admin', false)->orderBy('name')->get(['id', 'name', 'email']),
            'today' => today('Asia/Makassar')->toDateString(), 'currentPeriod' => today('Asia/Makassar')->format('Y-m'),
        ]);
    }

    public function store(TagihanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        try {
            $invoice = new Tagihan;
            $invoice->number = 'LS-'.Str::ulid();
            $invoice->user_id = $data['user_id'];
            $invoice->created_by = $request->user()->id;
            $invoice->kind = $data['kind'];
            $invoice->period = $data['kind'] === 'monthly' ? $data['period'] : null;
            $invoice->period_key = $invoice->period ? $invoice->user_id.':'.$invoice->period : null;
            $invoice->title = $data['title'];
            $invoice->description = $data['description'] ?? null;
            $invoice->amount = $data['amount'];
            $invoice->due_date = $data['due_date'];
            $invoice->save();
        } catch (UniqueConstraintViolationException $exception) {
            if ($data['kind'] !== 'monthly') throw $exception;
            throw ValidationException::withMessages(['period' => __('Tagihan bulan ini sudah ada untuk pengguna tersebut.')]);
        }
        return to_route('billing.show', $invoice)->with('success', __('Tagihan berhasil dibuat.'));
    }

    public function show(Tagihan $tagihan, MidtransGateway $gateway): Response
    {
        Gate::authorize('view', $tagihan);
        return Inertia::render('Billing/Show', [
            'invoice' => [...$this->summary($tagihan), 'description' => $tagihan->description,
                'canCancel' => Gate::allows('cancel', $tagihan) && ! $tagihan->payments()->whereNotNull('active_key')->exists(),
                'canPay' => Gate::allows('pay', $tagihan),
                'cancelUrl' => route('billing.cancel', $tagihan),
                'payUrl' => route('billing.pay', $tagihan), 'syncUrl' => route('billing.sync', $tagihan),
            ],
            'gateway' => ['available' => $gateway->available(), 'environment' => $gateway->environment()],
            'payments' => $tagihan->payments()->latest('id')->limit(10)->get()->map(fn ($payment) => [
                'reference' => $payment->order_id, 'status' => $payment->status, 'method' => $payment->payment_type,
                'environment' => $payment->environment, 'createdAt' => $payment->created_at->toIso8601String(),
                'checkedAt' => $payment->checked_at?->toIso8601String(), 'paidAt' => $payment->paid_at?->toIso8601String(),
            ]),
        ]);
    }

    public function cancel(Tagihan $tagihan): RedirectResponse
    {
        Gate::authorize('cancel', $tagihan);
        DB::transaction(function () use ($tagihan) {
            $invoice = Tagihan::query()->lockForUpdate()->findOrFail($tagihan->id);
            Gate::authorize('cancel', $invoice);
            if ($invoice->payments()->whereNotNull('active_key')->exists()) {
                throw ValidationException::withMessages(['payment' => __('Tagihan memiliki pembayaran aktif. Periksa status sebelum membatalkan.')]);
            }
            $invoice->status = 'cancelled';
            $invoice->cancelled_at = now();
            $invoice->period_key = null;
            $invoice->save();
        }, 3);
        return to_route('billing.show', $tagihan)->with('success', __('Tagihan berhasil dibatalkan.'));
    }

    private function summary(Tagihan $invoice): array
    {
        return [
            'id' => $invoice->id, 'number' => $invoice->number, 'title' => $invoice->title,
            'recipient' => $invoice->user->name, 'kind' => $invoice->kind, 'period' => $invoice->period,
            'amount' => $invoice->amount, 'status' => $invoice->status, 'overdue' => $invoice->isOverdue(),
            'dueDate' => $invoice->due_date->format('Y-m-d'), 'createdAt' => $invoice->created_at->toIso8601String(),
            'paidAt' => $invoice->paid_at?->toIso8601String(), 'detailUrl' => route('billing.show', $invoice),
            'paymentEnvironment' => $invoice->payment_environment,
        ];
    }
}

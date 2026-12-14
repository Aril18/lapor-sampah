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
use Symfony\Component\HttpFoundation\StreamedResponse;

class TagihanController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(Tagihan::STATUSES)], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = Tagihan::query()->visibleTo($request->user());
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totals = [
            'outstanding' => (int) (clone $query)->where('status', 'unpaid')->sum('amount'),
            'sandboxPaid' => (int) (clone $query)->where('status', 'paid')->whereNotNull('paid_payment_id')->where('payment_environment', 'sandbox')->sum('amount'),
            'productionPaid' => (int) (clone $query)->where('status', 'paid')->whereNotNull('paid_payment_id')->where('payment_environment', 'production')->sum('amount'),
        ];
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
            'totals' => $totals,
            'exportUrl' => $request->user()->is_admin ? route('billing.export', ['q' => $search, 'status' => $filters['status'] ?? '']) : null,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Tagihan::class);
        return Inertia::render('Billing/Create', [
            'tariffs' => \App\Models\ServiceTariff::current()->values(),
            'recipients' => User::query()->where('is_admin', false)->whereDoesntHave('collectionStaff')->orderBy('name')->get(['id', 'name', 'email']),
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
                'receiptUrl' => $tagihan->status === 'paid' && $tagihan->paidPayment?->status === 'paid' ? route('billing.receipt', $tagihan) : null,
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

    public function receipt(Tagihan $tagihan): Response|RedirectResponse
    {
        Gate::authorize('view', $tagihan);
        $payment = $tagihan->paidPayment;
        if ($tagihan->status !== 'paid' || ! $payment || $payment->status !== 'paid'
            || $payment->tagihan_id !== $tagihan->id || $payment->amount !== $tagihan->amount) {
            return to_route('billing.show', $tagihan)->withErrors(['payment' => __('Bukti pembayaran tersedia setelah pembayaran terverifikasi.')]);
        }
        return Inertia::render('Billing/Receipt', [
            'receipt' => [
                'number' => $tagihan->number, 'title' => $tagihan->title, 'kind' => $tagihan->kind, 'period' => $tagihan->period,
                'payer' => $payment->payer_name ?? $tagihan->user->name, 'email' => $payment->payer_email ?? $tagihan->user->email,
                'amount' => $payment->amount, 'confirmedAt' => $payment->paid_at?->toIso8601String(),
                'reference' => $payment->order_id, 'method' => $payment->payment_type,
                'environment' => $payment->environment, 'detailUrl' => route('billing.show', $tagihan),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('create', Tagihan::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(Tagihan::STATUSES)]]);
        $query = Tagihan::query()->with(['user', 'paidPayment']);
        $search = trim($filters['q'] ?? '');
        if ($search !== '') $query->where(fn ($query) => $query->where('number', 'like', '%'.$search.'%')->orWhere('title', 'like', '%'.$search.'%'));
        if ($filters['status'] ?? '') $query->where('status', $filters['status']);
        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Nomor tagihan', 'Penerima', 'Layanan', 'Periode', 'Nominal IDR', 'Status', 'Jatuh tempo', 'Dikonfirmasi', 'Lingkungan', 'Referensi pembayaran'], ',', '"', '');
            foreach ($query->latest('id')->lazy(200) as $invoice) {
                $row = [$invoice->number, $invoice->paidPayment?->payer_name ?? $invoice->user->name,
                    $invoice->kind, $invoice->period, $invoice->amount, $invoice->status,
                    $invoice->due_date->format('Y-m-d'), $invoice->paid_at?->toIso8601String(),
                    $invoice->payment_environment, $invoice->paidPayment?->order_id];
                $row = array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+\-@]|[\t\r\n])/u', $value) ? "'".$value : $value, $row);
                fputcsv($output, $row, ',', '"', '');
            }
            fclose($output);
        }, 'tagihan-lapor-sampah.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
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

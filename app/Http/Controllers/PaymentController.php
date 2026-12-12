<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\PaymentAttempt;
use App\Models\Tagihan;
use App\Services\BillingPaymentService;
use App\Services\MidtransGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function checkout(Request $request, Tagihan $tagihan, BillingPaymentService $payments): Response
    {
        Gate::authorize('pay', $tagihan);
        try {
            $url = $payments->checkout($request->user(), $tagihan);
        } catch (PaymentGatewayException $exception) {
            return to_route('billing.show', $tagihan)->withErrors(['payment' => __($exception->getMessage())]);
        }
        if ($url === null) return to_route('billing.show', $tagihan)->with('success', __('Status pembayaran telah diperiksa.'));
        return $request->header('X-Inertia') ? Inertia::location($url) : redirect()->away($url);
    }

    public function sync(Tagihan $tagihan, BillingPaymentService $payments): RedirectResponse
    {
        Gate::authorize('view', $tagihan);
        $attempt = $tagihan->paidPayment ?? $tagihan->payments()->latest('id')->first();
        if (! $attempt) return to_route('billing.show', $tagihan)->withErrors(['payment' => __('Belum ada transaksi pembayaran untuk tagihan ini.')]);
        try {
            $payments->sync($attempt);
        } catch (PaymentGatewayException $exception) {
            return to_route('billing.show', $tagihan)->withErrors(['payment' => __($exception->getMessage())]);
        }
        return to_route('billing.show', $tagihan)->with('success', __('Status pembayaran telah diperiksa.'));
    }

    public function notification(Request $request, MidtransGateway $gateway, BillingPaymentService $payments): JsonResponse
    {
        if (strlen($request->getContent()) > 32768) return response()->json(['message' => 'Payload too large.'], 413);
        $payload = $request->validate([
            'order_id' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._~\-]+$/D'],
            'status_code' => ['required', 'regex:/^\d{3}$/D'],
            'gross_amount' => ['required', 'regex:/^\d{1,10}(?:\.0{1,2})?$/D'],
            'signature_key' => ['required', 'string', 'size:128', 'regex:/^[a-fA-F0-9]+$/D'],
            'merchant_id' => ['required', 'string', 'max:100'],
        ]);
        if (! $gateway->configured()) return response()->json(['message' => 'Payment configuration unavailable.'], 503);
        if (! $gateway->validSignature($payload) || $payload['merchant_id'] !== config('services.midtrans.merchant_id')) {
            return response()->json(['message' => 'Invalid notification.'], 403);
        }
        $attempt = PaymentAttempt::query()->where('order_id', $payload['order_id'])->first();
        if (! $attempt) return response()->json(['message' => 'Unknown order.'], 404);
        if ((int) $payload['gross_amount'] !== $attempt->amount) return response()->json(['message' => 'Amount mismatch.'], 422);
        try {
            // Signature hanya pemeriksaan awal. Status final diambil langsung dari API Midtrans.
            $payments->sync($attempt);
        } catch (PaymentGatewayException $exception) {
            return response()->json(['message' => 'Payment status could not be verified.'], 503);
        }
        return response()->json(['received' => true]);
    }
}

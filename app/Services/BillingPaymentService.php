<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\PaymentAttempt;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class BillingPaymentService
{
    public function __construct(private MidtransGateway $gateway) {}

    public function checkout(User $user, Tagihan $tagihan): ?string
    {
        if (! $this->gateway->available()) throw new PaymentGatewayException('Pembayaran online belum diaktifkan oleh pengelola.');
        try {
            [$attempt, $new] = DB::transaction(function () use ($user, $tagihan) {
                $invoice = Tagihan::query()->lockForUpdate()->findOrFail($tagihan->id);
                Gate::forUser($user)->authorize('pay', $invoice);
                if ($invoice->payment_environment && $invoice->payment_environment !== $this->gateway->environment()) {
                    throw new PaymentGatewayException('Lingkungan pembayaran berbeda. Hubungi pengelola.');
                }
                $active = $invoice->payments()->where('active_key', $invoice->id)->first();
                if ($active) return [$active, false];
                $invoice->payment_environment = $this->gateway->environment();
                $invoice->save();
                $attempt = new PaymentAttempt;
                $attempt->tagihan_id = $invoice->id;
                $attempt->order_id = 'LS-PAY-'.Str::ulid();
                $attempt->environment = $this->gateway->environment();
                $attempt->amount = $invoice->amount;
                $attempt->payer_name = $invoice->user->name;
                $attempt->payer_email = $invoice->user->email;
                $attempt->active_key = $invoice->id;
                $attempt->status = 'creating';
                $attempt->expires_at = now()->addHours(24);
                $attempt->save();
                return [$attempt, true];
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw new PaymentGatewayException('Pembayaran sedang disiapkan. Periksa status beberapa saat lagi.');
        }
        if (! $new) {
            $this->sync($attempt);
            $attempt->refresh();
            if ($attempt->status === 'pending' && $attempt->expires_at->isFuture() && $this->gateway->validCheckoutUrl($attempt->checkout_url)) return $attempt->checkout_url;
            if (in_array($attempt->status, ['paid', 'expired', 'failed', 'review'], true)) return null;
            throw new PaymentGatewayException('Status telah diperiksa. Muat ulang tagihan sebelum melanjutkan pembayaran.');
        }
        $checkout = $this->gateway->create($attempt);
        DB::transaction(function () use ($attempt, $checkout) {
            $invoice = Tagihan::query()->lockForUpdate()->findOrFail($attempt->tagihan_id);
            $payment = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            if ($payment->status === 'creating' && $invoice->status === 'unpaid') {
                $payment->checkout_url = $checkout['url'];
                $payment->status = 'pending';
                $payment->save();
            }
        }, 3);
        return $tagihan->fresh()->status === 'unpaid' ? $checkout['url'] : null;
    }

    public function sync(PaymentAttempt $attempt): void
    {
        $data = $this->gateway->status($attempt);
        if ($data === null) {
            DB::transaction(function () use ($attempt) {
                Tagihan::query()->lockForUpdate()->findOrFail($attempt->tagihan_id);
                $payment = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
                $payment->checked_at = now();
                if (in_array($payment->status, ['creating', 'pending'], true) && $payment->expires_at->isPast()) {
                    $payment->status = 'expired';
                    $payment->active_key = null;
                }
                $payment->save();
            }, 3);
            return;
        }
        $this->apply($attempt, $data);
    }

    private function apply(PaymentAttempt $attempt, array $data): void
    {
        $amount = $data['gross_amount'] ?? null;
        if (! is_scalar($amount) || ! preg_match('/^\d{1,10}(?:\.0{1,2})?$/D', (string) $amount)
            || (int) $amount !== $attempt->amount || ($data['order_id'] ?? null) !== $attempt->order_id
            || ($data['currency'] ?? null) !== 'IDR' || ! is_string($data['transaction_id'] ?? null)
            || $data['transaction_id'] === '' || strlen($data['transaction_id']) > 100
            || (isset($data['merchant_id']) && $data['merchant_id'] !== config('services.midtrans.merchant_id'))) {
            throw new PaymentGatewayException('Data konfirmasi pembayaran tidak sesuai dengan tagihan.');
        }
        $status = $data['transaction_status'] ?? '';
        $fraudSafe = ! isset($data['fraud_status']) || $data['fraud_status'] === 'accept';
        $paid = in_array($status, ['capture', 'settlement'], true) && (string) ($data['status_code'] ?? '') === '200' && $fraudSafe;
        $review = in_array($status, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true);
        $terminal = in_array($status, ['deny', 'cancel', 'expire', 'failure'], true);
        DB::transaction(function () use ($attempt, $data, $status, $paid, $review, $terminal) {
            $invoice = Tagihan::query()->lockForUpdate()->findOrFail($attempt->tagihan_id);
            $payment = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            if ($invoice->amount !== $payment->amount || ($payment->gateway_transaction_id && $payment->gateway_transaction_id !== $data['transaction_id'])) {
                throw new PaymentGatewayException('Data konfirmasi pembayaran tidak sesuai dengan tagihan.');
            }
            $payment->checked_at = now();
            $payment->gateway_transaction_id ??= $data['transaction_id'];
            $payment->payment_type = is_string($data['payment_type'] ?? null) ? substr($data['payment_type'], 0, 40) : $payment->payment_type;
            // Status lunas tidak boleh turun karena notifikasi pending/gagal yang datang terlambat.
            if ($review || ($paid && ($invoice->status === 'cancelled' || ($invoice->paid_payment_id && $invoice->paid_payment_id !== $payment->id)))) {
                $payment->status = 'review';
                $payment->active_key = null;
                $invoice->status = 'review';
                $payment->gateway_status = $status;
            } elseif ($paid && $payment->status !== 'review' && $invoice->status !== 'review') {
                $payment->status = 'paid';
                $payment->active_key = null;
                $payment->paid_at ??= now();
                $payment->gateway_status = $status;
                $invoice->status = 'paid';
                $invoice->paid_at ??= $payment->paid_at;
                $invoice->paid_payment_id = $payment->id;
            } elseif (! in_array($payment->status, ['paid', 'review'], true)) {
                if ($terminal) {
                    $payment->status = $status === 'expire' ? 'expired' : 'failed';
                    $payment->active_key = null;
                } elseif ($status === 'pending' && $payment->active_key !== null) {
                    $payment->status = 'pending';
                }
                $payment->gateway_status = substr((string) $status, 0, 40);
            }
            $payment->save();
            $invoice->save();
        }, 3);
    }
}

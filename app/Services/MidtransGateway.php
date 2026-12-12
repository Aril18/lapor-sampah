<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\PaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransGateway
{
    public function environment(): string
    {
        return (string) config('services.midtrans.environment', 'sandbox');
    }

    public function configured(): bool
    {
        return in_array($this->environment(), ['sandbox', 'production'], true)
            && filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.signature_key'))
            && filled(config('services.midtrans.merchant_id'));
    }

    public function available(): bool
    {
        return (bool) config('services.midtrans.enabled') && $this->configured()
            && ($this->environment() !== 'production' || str_starts_with(config('app.url'), 'https://'));
    }

    public function requireConfigured(): void
    {
        if (! $this->configured()) throw new PaymentGatewayException('Pembayaran online belum diaktifkan oleh pengelola.');
    }

    private function request(): PendingRequest
    {
        $this->requireConfigured();
        return Http::withBasicAuth(config('services.midtrans.server_key'), '')->acceptJson()->asJson()
            ->timeout(10)->connectTimeout(5)->withOptions(['allow_redirects' => false]);
    }

    public function create(PaymentAttempt $attempt): array
    {
        $invoice = $attempt->tagihan;
        $base = $this->environment() === 'production' ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        try {
            // Jangan retry POST otomatis: satu order_id selalu mewakili satu usaha pembayaran.
            $response = $this->request()->post($base.'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $attempt->order_id, 'gross_amount' => $attempt->amount],
                'item_details' => [['id' => $invoice->number, 'price' => $attempt->amount, 'quantity' => 1, 'name' => Str::limit($invoice->title, 45, '')]],
                'customer_details' => ['first_name' => Str::limit($attempt->payer_name ?? $invoice->user->name, 50, ''), 'email' => $attempt->payer_email ?? $invoice->user->email],
                'callbacks' => ['finish' => rtrim(config('app.url'), '/').route('billing.show', $invoice, false)],
                'expiry' => ['start_time' => $attempt->created_at->timezone('Asia/Makassar')->format('Y-m-d H:i:s O'), 'unit' => 'hours', 'duration' => 24],
            ]);
        } catch (ConnectionException $exception) {
            // Hasil jaringan belum pasti. Simpan order agar klik ulang tidak membuat tagihan gateway ganda.
            throw new PaymentGatewayException('Koneksi pembayaran terganggu. Periksa status sebelum mencoba lagi.');
        }
        if (! $response->successful()) {
            if ($response->clientError()) {
                PaymentAttempt::query()->whereKey($attempt->id)->where('status', 'creating')->update(['status' => 'failed', 'active_key' => null]);
            }
            throw new PaymentGatewayException('Layanan pembayaran belum dapat menyiapkan transaksi. Hubungi pengelola.');
        }
        $url = $response->json('redirect_url');
        if (! is_string($response->json('token')) || ! $this->validCheckoutUrl($url)) {
            throw new PaymentGatewayException('Respons pembayaran belum dapat digunakan. Periksa status pembayaran.');
        }
        return ['url' => $url];
    }

    public function validCheckoutUrl(mixed $url): bool
    {
        if (! is_string($url)) return false;
        $parts = parse_url($url);
        $host = $this->environment() === 'production' ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === $host
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && (! isset($parts['port']) || $parts['port'] === 443) && str_starts_with($parts['path'] ?? '', '/snap/');
    }

    public function status(PaymentAttempt $attempt): ?array
    {
        $this->requireConfigured();
        if ($attempt->environment !== $this->environment()) throw new PaymentGatewayException('Lingkungan pembayaran berbeda. Hubungi pengelola.');
        $base = $this->environment() === 'production' ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        try {
            $response = $this->request()->get($base.'/v2/'.rawurlencode($attempt->order_id).'/status');
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('Koneksi pembayaran terganggu. Periksa status sebelum mencoba lagi.');
        }
        // Snap belum memilih metode pembayaran juga mengembalikan 404; itu bukan bukti lunas/gagal.
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') return null;
        if (! $response->successful() || ! is_array($response->json())) throw new PaymentGatewayException('Status pembayaran belum dapat diperiksa. Coba lagi nanti.');
        return $response->json();
    }

    public function validSignature(array $payload): bool
    {
        $this->requireConfigured();
        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('services.midtrans.signature_key'));
        return hash_equals($expected, strtolower($payload['signature_key']));
    }
}

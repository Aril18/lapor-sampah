<?php

namespace Tests\Feature;

use App\Models\PaymentAttempt;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.midtrans.enabled' => true, 'services.midtrans.environment' => 'sandbox',
            'services.midtrans.server_key' => 'test-server-key', 'services.midtrans.signature_key' => 'test-signature-secret',
            'services.midtrans.merchant_id' => 'test-merchant']);
        $this->owner = User::factory()->create();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_checkout_uses_stored_amount_and_private_server_key_and_only_owner_can_pay(): void
    {
        $invoice = $this->invoice();
        $this->fakeGateway(['https://app.sandbox.midtrans.com/*' => Http::response($this->checkoutResponse(), 201)]);
        $this->post('/tagihan/'.$invoice->id.'/bayar')->assertRedirect('/masuk');
        $this->actingAs($this->admin)->post('/tagihan/'.$invoice->id.'/bayar')->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/tagihan/'.$invoice->id.'/bayar')->assertForbidden();
        $this->pay($invoice, ['amount' => 1, 'user_id' => $this->admin->id, 'status' => 'paid'])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', $this->checkoutResponse()['redirect_url']);
        $attempt = PaymentAttempt::firstOrFail();
        $this->assertSame(25000, $attempt->amount);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['transaction_details']['gross_amount'] === 25000
            && $request['transaction_details']['order_id'] === $attempt->order_id
            && $request['customer_details']['email'] === $this->owner->email
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-server-key:')));
        $this->withoutHeaders(['X-Inertia'])->get('/tagihan/'.$invoice->id)->assertInertia(fn (Assert $page) => $page
            ->where('gateway.environment', 'sandbox')->where('gateway.available', true)
            ->missing('gateway.server_key')->missing('gateway.signature_key')->missing('payments.0.checkout_url'))
            ->assertDontSee('test-server-key')->assertDontSee('test-signature-secret');
    }

    public function test_disabled_configuration_does_not_create_or_send_a_payment(): void
    {
        $invoice = $this->invoice();
        config(['services.midtrans.enabled' => false]);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('payment_attempts', 0);
        Http::assertNothingSent();
        config(['services.midtrans.enabled' => true, 'services.midtrans.signature_key' => null]);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        Http::assertNothingSent();
    }

    public function test_repeated_checkout_reuses_one_order_and_active_checkout_cannot_be_cancelled(): void
    {
        $invoice = $this->invoice();
        $this->fakeGateway([
            'https://app.sandbox.midtrans.com/*' => Http::response($this->checkoutResponse(), 201),
            'https://api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404),
        ]);
        $this->pay($invoice)->assertStatus(409);
        $this->pay($invoice)->assertStatus(409);
        $this->assertDatabaseCount('payment_attempts', 1);
        Http::assertSentCount(2);
        $this->actingAs($this->admin)->patch('/tagihan/'.$invoice->id.'/batal')->assertSessionHasErrors('payment');
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_valid_notification_verifies_remote_status_and_duplicates_do_not_downgrade_paid(): void
    {
        $invoice = $this->invoice();
        $attempt = $this->attempt($invoice);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($attempt->id, $invoice->fresh()->paid_payment_id);
        $paidAt = $invoice->fresh()->paid_at->toIso8601String();
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt, ['transaction_status' => 'pending', 'status_code' => '201']))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($paidAt, $invoice->fresh()->paid_at->toIso8601String());
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->active_key);
    }

    public function test_signed_payload_and_browser_success_parameters_cannot_fake_a_settlement(): void
    {
        $invoice = $this->invoice();
        $attempt = $this->attempt($invoice);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt, ['transaction_status' => 'pending', 'status_code' => '201']))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt) + ['transaction_status' => 'settlement'])->assertOk();
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->actingAs($this->owner)->get('/tagihan/'.$invoice->id.'?transaction_status=settlement&status_code=200')->assertOk();
        $this->assertSame('unpaid', $invoice->fresh()->status);
        Http::assertSentCount(1);
    }

    public function test_invalid_signature_merchant_and_amount_are_rejected_before_api_calls(): void
    {
        $attempt = $this->attempt($this->invoice());
        $payload = $this->notification($attempt);
        $this->postJson('/api/payments/midtrans/notification', array_replace($payload, ['signature_key' => str_repeat('a', 128)]))->assertForbidden();
        $this->postJson('/api/payments/midtrans/notification', array_replace($payload, ['merchant_id' => 'wrong-merchant']))->assertForbidden();
        $wrongAmount = array_replace($payload, ['gross_amount' => '1.00']);
        $wrongAmount['signature_key'] = $this->signature($wrongAmount);
        $this->postJson('/api/payments/midtrans/notification', $wrongAmount)->assertStatus(422);
        Http::assertNothingSent();
        $this->assertSame('unpaid', $attempt->tagihan->status);
    }

    public function test_mismatched_remote_order_amount_currency_or_merchant_never_marks_paid(): void
    {
        $invoice = $this->invoice();
        $attempt = $this->attempt($invoice);
        foreach ([['order_id' => 'different-order'], ['gross_amount' => '1.00'], ['gross_amount' => '25000.01'],
            ['currency' => 'USD'], ['merchant_id' => 'another-merchant'], ['transaction_id' => '']] as $invalid) {
            $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt, $invalid))]);
            $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertStatus(503);
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    public function test_capture_with_fraud_challenge_does_not_mark_paid(): void
    {
        $invoice = $this->invoice();
        $attempt = $this->attempt($invoice);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt, ['transaction_status' => 'capture', 'fraud_status' => 'challenge']))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_timeout_keeps_order_reserved_until_expiry_and_confirmed_not_found(): void
    {
        $invoice = $this->invoice();
        $this->fakeGateway([
            'https://app.sandbox.midtrans.com/*' => fn () => throw new ConnectionException('Simulated timeout'),
            'https://api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404),
        ]);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('payment_attempts', 1);
        $attempt = PaymentAttempt::first();
        $this->assertSame('creating', $attempt->status);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->travel(25)->hours();
        $this->post('/tagihan/'.$invoice->id.'/cek-pembayaran')->assertSessionHasNoErrors();
        $this->assertSame('expired', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->active_key);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->fakeGateway(['https://app.sandbox.midtrans.com/*' => Http::response($this->checkoutResponse(), 201)]);
        $this->pay($invoice)->assertStatus(409);
        $this->assertDatabaseCount('payment_attempts', 2);
    }

    public function test_cancelled_and_wrong_environment_bills_cannot_start_new_checkout(): void
    {
        $invoice = $this->invoice();
        $invoice->status = 'cancelled';
        $invoice->save();
        $this->pay($invoice)->assertForbidden();
        $invoice->status = 'unpaid';
        $invoice->payment_environment = 'production';
        $invoice->save();
        $this->pay($invoice)->assertSessionHasErrors('payment');
        Http::assertNothingSent();
    }

    public function test_unsafe_checkout_redirect_and_api_failures_do_not_claim_success(): void
    {
        $invoice = $this->invoice();
        $this->fakeGateway(['https://app.sandbox.midtrans.com/*' => Http::response(['token' => 'token', 'redirect_url' => 'https://evil.example/snap/checkout'], 201)]);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertNull(PaymentAttempt::first()->checkout_url);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response([], 500)]);
        $this->post('/tagihan/'.$invoice->id.'/cek-pembayaran')->assertSessionHasErrors('payment');
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_refund_or_double_payment_requires_review_and_cannot_be_overwritten_by_old_settlement(): void
    {
        $invoice = $this->invoice();
        $attempt = $this->attempt($invoice);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt, ['transaction_status' => 'refund']))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame('review', $invoice->fresh()->status);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($attempt))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($attempt))->assertOk();
        $this->assertSame('review', $invoice->fresh()->status);
    }

    public function test_definite_api_rejection_releases_reservation_for_retry(): void
    {
        $invoice = $this->invoice();
        $this->fakeGateway(['https://app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['invalid request']], 400)]);
        $this->pay($invoice)->assertSessionHasErrors('payment');
        $this->assertSame('failed', PaymentAttempt::first()->status);
        $this->assertNull(PaymentAttempt::first()->active_key);
        $this->fakeGateway(['https://app.sandbox.midtrans.com/*' => Http::response($this->checkoutResponse(), 201)]);
        $this->pay($invoice)->assertStatus(409);
        $this->assertDatabaseCount('payment_attempts', 2);
    }

    public function test_second_verified_payment_and_notifications_signed_with_server_key_are_not_silently_accepted(): void
    {
        $invoice = $this->invoice();
        $first = $this->attempt($invoice);
        $payload = $this->notification($first);
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key');
        $this->postJson('/api/payments/midtrans/notification', $payload)->assertForbidden();
        Http::assertNothingSent();
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($first))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($first))->assertOk();
        $second = $this->attempt($invoice);
        $this->fakeGateway(['https://api.sandbox.midtrans.com/*' => Http::response($this->gatewayStatus($second))]);
        $this->postJson('/api/payments/midtrans/notification', $this->notification($second))->assertOk();
        $this->assertSame('review', $invoice->fresh()->status);
        $this->assertSame($first->id, $invoice->fresh()->paid_payment_id);
    }

    private function pay(Tagihan $invoice, array $data = [])
    {
        return $this->actingAs($this->owner)->from('/tagihan/'.$invoice->id)->withHeaders(['X-Inertia' => 'true'])->post('/tagihan/'.$invoice->id.'/bayar', $data);
    }

    private function fakeGateway(array $stubs): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake($stubs);
    }

    private function invoice(): Tagihan
    {
        $invoice = new Tagihan;
        $invoice->number = 'LS-TEST-'.\Illuminate\Support\Str::ulid();
        $invoice->user_id = $this->owner->id;
        $invoice->created_by = $this->admin->id;
        $invoice->kind = 'pickup';
        $invoice->title = 'Penjemputan sampah';
        $invoice->amount = 25000;
        $invoice->due_date = today()->addDays(7);
        $invoice->save();
        return $invoice;
    }

    private function attempt(Tagihan $invoice): PaymentAttempt
    {
        $invoice->payment_environment = 'sandbox';
        $invoice->save();
        $attempt = new PaymentAttempt;
        $attempt->tagihan_id = $invoice->id;
        $attempt->order_id = 'LS-PAY-'.\Illuminate\Support\Str::ulid();
        $attempt->environment = 'sandbox';
        $attempt->amount = $invoice->amount;
        $attempt->active_key = $invoice->id;
        $attempt->status = 'pending';
        $attempt->expires_at = now()->addHours(24);
        $attempt->save();
        return $attempt;
    }

    private function gatewayStatus(PaymentAttempt $attempt, array $changes = []): array
    {
        return array_replace(['order_id' => $attempt->order_id, 'gross_amount' => '25000.00', 'currency' => 'IDR',
            'transaction_id' => 'transaction-'.$attempt->id, 'merchant_id' => 'test-merchant', 'transaction_status' => 'settlement',
            'status_code' => '200', 'fraud_status' => 'accept', 'payment_type' => 'qris'], $changes);
    }

    private function notification(PaymentAttempt $attempt): array
    {
        $payload = ['order_id' => $attempt->order_id, 'gross_amount' => '25000.00', 'status_code' => '200', 'merchant_id' => 'test-merchant'];
        return $payload + ['signature_key' => $this->signature($payload)];
    }

    private function signature(array $payload): string
    {
        return hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-signature-secret');
    }

    private function checkoutResponse(): array
    {
        return ['token' => 'test-snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-token'];
    }
}

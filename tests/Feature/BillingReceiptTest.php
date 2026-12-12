<?php

namespace Tests\Feature;

use App\Models\PaymentAttempt;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BillingReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_receipt_is_private_uses_payer_snapshot_and_clearly_marks_sandbox(): void
    {
        [$invoice, $owner, $admin] = $this->paidInvoice('sandbox');
        $owner->name = 'Nama akun berubah';
        $owner->save();
        $this->get('/tagihan/'.$invoice->id.'/bukti')->assertRedirect('/masuk');
        $this->actingAs($owner)->get('/tagihan/'.$invoice->id.'/bukti')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Billing/Receipt')->where('receipt.environment', 'sandbox')->where('receipt.payer', 'Nama saat membayar')
            ->where('receipt.amount', 25000)->missing('receipt.checkout_url')->missing('receipt.signature_key'));
        $this->actingAs(User::factory()->create())->get('/tagihan/'.$invoice->id.'/bukti')->assertForbidden();
        $this->actingAs($admin)->get('/tagihan/'.$invoice->id.'/bukti')->assertOk();
        $invoice->status = 'review';
        $invoice->save();
        $this->get('/tagihan/'.$invoice->id.'/bukti')->assertRedirect('/tagihan/'.$invoice->id)->assertSessionHasErrors('payment');
    }

    public function test_unverified_or_inconsistent_paid_flags_cannot_produce_a_receipt(): void
    {
        [$invoice, $owner] = $this->paidInvoice('sandbox');
        $this->actingAs($owner);
        $payment = $invoice->paidPayment;
        $invoice->paid_payment_id = null;
        $invoice->save();
        $this->get('/tagihan/'.$invoice->id.'/bukti')->assertRedirect('/tagihan/'.$invoice->id);
        $invoice->paid_payment_id = $payment->id;
        $invoice->amount = 30000;
        $invoice->save();
        $this->get('/tagihan/'.$invoice->id.'/bukti')->assertRedirect('/tagihan/'.$invoice->id);
    }

    public function test_totals_separate_real_payments_from_simulation_and_respect_ownership(): void
    {
        [$sandbox, $owner, $admin] = $this->paidInvoice('sandbox');
        [$production] = $this->paidInvoice('production');
        $this->actingAs($owner)->get('/tagihan')->assertInertia(fn (Assert $page) => $page
            ->where('totals.sandboxPaid', 25000)->where('totals.productionPaid', 0)->where('exportUrl', null));
        $this->actingAs($admin)->get('/tagihan')->assertInertia(fn (Assert $page) => $page
            ->where('totals.sandboxPaid', 25000)->where('totals.productionPaid', 25000));
        $production->status = 'review';
        $production->save();
        $this->get('/tagihan')->assertInertia(fn (Assert $page) => $page->where('totals.productionPaid', 0));
    }

    public function test_csv_export_is_admin_only_filtered_and_neutralizes_spreadsheet_formulas(): void
    {
        [$invoice, $owner, $admin] = $this->paidInvoice('sandbox');
        $payment = $invoice->paidPayment;
        $payment->payer_name = '=HYPERLINK("https://example.test")';
        $payment->save();
        $this->actingAs($owner)->get('/tagihan/ekspor')->assertForbidden();
        $response = $this->actingAs($admin)->get('/tagihan/ekspor?q=Iuran&status=paid')->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->assertHeader('X-Content-Type-Options', 'nosniff');
        $csv = $response->streamedContent();
        $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), array_filter(explode("\n", trim($csv))));
        $this->assertCount(2, $rows);
        $this->assertSame("'=HYPERLINK(\"https://example.test\")", $rows[1][1]);
        $this->assertSame('25000', $rows[1][4]);
        $this->assertSame('sandbox', $rows[1][8]);
        $this->assertStringNotContainsString('checkout_url', $csv);
        $empty = $this->get('/tagihan/ekspor?status=unpaid')->streamedContent();
        $this->assertStringNotContainsString($invoice->number, $empty);
    }

    private function paidInvoice(string $environment): array
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $invoice = new Tagihan;
        $invoice->number = 'LS-RCPT-'.\Illuminate\Support\Str::ulid();
        $invoice->user_id = $owner->id;
        $invoice->created_by = $admin->id;
        $invoice->kind = 'monthly';
        $invoice->period = '2026-12';
        $invoice->title = 'Iuran kebersihan';
        $invoice->amount = 25000;
        $invoice->due_date = '2026-12-31';
        $invoice->payment_environment = $environment;
        $invoice->save();
        $payment = new PaymentAttempt;
        $payment->tagihan_id = $invoice->id;
        $payment->order_id = 'LS-PAY-'.\Illuminate\Support\Str::ulid();
        $payment->environment = $environment;
        $payment->amount = $invoice->amount;
        $payment->payer_name = 'Nama saat membayar';
        $payment->payer_email = $owner->email;
        $payment->status = 'paid';
        $payment->payment_type = 'qris';
        $payment->expires_at = now()->addDay();
        $payment->paid_at = now();
        $payment->save();
        $invoice->status = 'paid';
        $invoice->paid_at = $payment->paid_at;
        $invoice->paid_payment_id = $payment->id;
        $invoice->save();
        return [$invoice, $owner, $admin];
    }
}

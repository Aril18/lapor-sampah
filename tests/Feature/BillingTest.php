<?php

namespace Tests\Feature;

use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_issue_invoices_and_amount_and_status_come_from_server(): void
    {
        $user = User::factory()->create();
        $this->get('/tagihan')->assertRedirect('/masuk');
        $this->actingAs($user)->get('/tagihan/buat')->assertForbidden();
        $this->post('/tagihan', $this->input($user))->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/tagihan', $this->input($user) + ['status' => 'paid', 'created_by' => $user->id])
            ->assertSessionHasNoErrors()->assertRedirect('/tagihan/1');
        $invoice = Tagihan::firstOrFail();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame($admin->id, $invoice->created_by);
        $this->assertSame(25000, $invoice->amount);
        $this->assertSame($user->id, $invoice->user_id);
    }

    public function test_users_see_only_their_invoices_and_admin_sees_all(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/tagihan', $this->input($owner));
        $mine = Tagihan::firstOrFail();
        $this->post('/tagihan', $this->input($other));
        $theirs = Tagihan::latest('id')->first();
        $this->actingAs($owner)->get('/tagihan')->assertInertia(fn (Assert $page) => $page
            ->component('Billing/Index')->has('invoices.data', 1)->where('invoices.data.0.id', $mine->id)
            ->where('counts.unpaid', 1)->missing('invoices.data.0.user.email'));
        $this->get('/tagihan/'.$theirs->id)->assertForbidden();
        $this->get('/tagihan/'.$mine->id)->assertInertia(fn (Assert $page) => $page
            ->component('Billing/Show')->where('invoice.canCancel', false)->where('invoice.canPay', true));
        $this->patch('/tagihan/'.$mine->id.'/batal')->assertForbidden();
        $this->actingAs($admin)->get('/tagihan')->assertInertia(fn (Assert $page) => $page->where('invoices.total', 2));
    }

    public function test_monthly_duplicates_are_prevented_and_cancellation_allows_corrected_reissue(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/tagihan', $this->input($user));
        $this->from('/tagihan/buat')->post('/tagihan', $this->input($user))->assertSessionHasErrors('period');
        $this->assertDatabaseCount('tagihans', 1);
        $this->patch('/tagihan/1/batal')->assertRedirect('/tagihan/1');
        $this->assertDatabaseHas('tagihans', ['id' => 1, 'status' => 'cancelled', 'period_key' => null]);
        $this->post('/tagihan', $this->input($user))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tagihans', 2);
        $invoice = Tagihan::latest('id')->first();
        $invoice->status = 'paid';
        $invoice->save();
        $this->patch('/tagihan/'.$invoice->id.'/batal')->assertForbidden();
    }

    public function test_invalid_amount_recipient_period_and_dates_are_rejected(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        foreach ([['amount' => 0], ['amount' => -1000], ['amount' => '25000.50'], ['amount' => 10000001],
            ['user_id' => $admin->id], ['user_id' => 999999], ['kind' => 'other'], ['period' => '2026-13'], ['period' => null], ['due_date' => 'bad']] as $invalid) {
            $this->from('/tagihan/buat')->post('/tagihan', array_replace($this->input($user), $invalid))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('tagihans', 0);
        $pickup = array_replace($this->input($user), ['kind' => 'pickup', 'period' => null]);
        $this->post('/tagihan', $pickup)->assertSessionHasNoErrors();
        $this->post('/tagihan', $pickup)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tagihans', 2);
        $this->assertNull(Tagihan::first()->period_key);
    }

    public function test_filter_pagination_and_overdue_status_keep_private_totals(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        for ($i = 0; $i < 12; $i++) $this->post('/tagihan', array_replace($this->input($user), ['kind' => 'pickup', 'period' => null, 'due_date' => today('Asia/Makassar')->subDay()->toDateString()]));
        $this->actingAs($user)->get('/tagihan?status=unpaid&q=Iuran&page=2')->assertInertia(fn (Assert $page) => $page
            ->has('invoices.data', 2)->where('invoices.total', 12)->where('invoices.data.0.overdue', true)->where('counts.unpaid', 12));
    }

    private function input(User $user): array
    {
        return ['user_id' => $user->id, 'kind' => 'monthly', 'period' => '2026-12', 'title' => 'Iuran kebersihan',
            'description' => 'Pengangkutan sampah bulanan.', 'amount' => 25000, 'due_date' => '2026-12-31'];
    }
}

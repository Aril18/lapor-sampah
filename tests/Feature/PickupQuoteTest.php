<?php

namespace Tests\Feature;

use App\Models\PickupRequest;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PickupQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_quotes_and_owner_approval_creates_one_invoice_at_server_price(): void
    {
        [$owner, $admin, $pickup] = $this->requestPickup();
        $this->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 15000, 'note' => 'Angkut 3 kantong', 'version' => 0])->assertForbidden();
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 15000, 'note' => 'Angkut 3 kantong', 'version' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tagihans', 0);
        $this->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1])->assertForbidden();
        $this->actingAs($owner)->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1, 'amount' => 1, 'created_by' => $owner->id])->assertSessionHasNoErrors();
        $invoice = Tagihan::firstOrFail();
        $this->assertSame(15000, $invoice->amount);
        $this->assertSame($admin->id, $invoice->created_by);
        $this->assertSame($owner->id, $invoice->user_id);
        $this->assertSame($pickup->id, $invoice->pickup_request_id);
        $this->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1])->assertSessionHasErrors('workflow');
        $this->assertDatabaseCount('tagihans', 1);
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 17000, 'note' => 'Ubah', 'version' => 1])->assertSessionHasErrors('workflow');
        $this->patch('/tagihan/'.$invoice->id.'/batal')->assertForbidden();
    }

    public function test_stale_quote_cannot_be_accepted_and_declining_does_not_create_invoice(): void
    {
        [$owner, $admin, $pickup] = $this->requestPickup();
        $this->actingAs($admin);
        $this->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 15000, 'note' => 'Awal', 'version' => 0]);
        $this->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 20000, 'note' => 'Revisi', 'version' => 1]);
        $this->actingAs($owner)->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1])->assertSessionHasErrors('workflow');
        $this->assertDatabaseCount('tagihans', 0);
        $this->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'decline', 'version' => 2])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $pickup->fresh()->status);
        $this->assertDatabaseCount('tagihans', 0);
    }

    public function test_owner_can_cancel_before_quote_and_invalid_amount_does_not_change_request(): void
    {
        [$owner, $admin, $pickup] = $this->requestPickup();
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => -100, 'note' => 'Biaya', 'version' => 0])->assertSessionHasErrors('amount');
        $this->actingAs($owner)->patch('/penjemputan/'.$pickup->id.'/batal')->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $pickup->fresh()->status);
        $this->assertDatabaseCount('tagihans', 0);
    }

    private function requestPickup(): array
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($owner)->post('/penjemputan', ['waste_type' => 'mixed', 'quantity' => '3 kantong', 'location' => 'Banjar', 'description' => 'Perlu diangkut']);
        return [$owner, $admin, PickupRequest::firstOrFail()];
    }
}

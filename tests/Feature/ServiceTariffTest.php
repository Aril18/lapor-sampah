<?php

namespace Tests\Feature;

use App\Models\PickupRequest;
use App\Models\ServiceTariff;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceTariffTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sets_optional_tariffs_and_stale_updates_are_rejected(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($owner)->get('/admin/tarif')->assertForbidden();
        $this->patch('/admin/tarif', $this->input())->assertForbidden();
        $this->actingAs($admin)->get('/admin/tarif')->assertInertia(fn (Assert $page) => $page->component('Billing/Tariffs')->where('tariffs.version', 0));
        $this->patch('/admin/tarif', $this->input())->assertSessionHasNoErrors();
        $this->assertSame(25000, ServiceTariff::current()->monthly_amount);
        $this->assertSame($admin->id, ServiceTariff::current()->updated_by);
        $this->patch('/admin/tarif', $this->input())->assertSessionHasErrors('version');
        $this->patch('/admin/tarif', [...$this->input(), 'version' => 1, 'monthly_amount' => -1])->assertSessionHasErrors('monthly_amount');
        $this->get('/tagihan/buat')->assertInertia(fn (Assert $page) => $page->where('tariffs.monthly_amount', 25000));
    }

    public function test_tariff_changes_never_reprice_accepted_quotes_or_existing_invoices(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->patch('/admin/tarif', $this->input());
        $this->actingAs($owner)->post('/penjemputan', ['waste_type' => 'mixed', 'quantity' => '3 kantong', 'location' => 'Banjar', 'description' => 'Perlu diangkut']);
        $pickup = PickupRequest::firstOrFail();
        $this->actingAs($admin)->get('/penjemputan/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->where('tariffHint.amount', 15000));
        $this->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 18000, 'note' => '3 kantong besar', 'version' => 0]);
        $this->actingAs($owner)->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1]);
        $this->actingAs($admin)->patch('/admin/tarif', [...$this->input(), 'version' => 1, 'mixed_amount' => 30000])->assertSessionHasNoErrors();
        $this->assertSame(18000, $pickup->fresh()->quoted_amount);
        $this->assertSame(18000, Tagihan::firstOrFail()->amount);
    }

    private function input(): array
    {
        return ['monthly_amount' => 25000, 'organic_amount' => null, 'recyclable_amount' => null, 'mixed_amount' => 15000, 'bulky_amount' => null, 'note' => 'Acuan per penjemputan', 'version' => 0];
    }
}

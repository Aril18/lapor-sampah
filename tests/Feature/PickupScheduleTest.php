<?php

namespace Tests\Feature;

use App\Models\CollectionStaff;
use App\Models\PaymentAttempt;
use App\Models\PickupRequest;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PickupScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_requires_admin_verified_payment_and_active_staff(): void
    {
        [$pickup, $owner, $admin, $invoice, $staff] = $this->fixture(false);
        $url = '/penjemputan/'.$pickup->id.'/jadwal';
        $input = $this->input($staff);
        $this->actingAs($owner)->post($url, $input)->assertForbidden();
        $this->actingAs($admin)->post($url, $input)->assertSessionHasErrors('payment');
        $invoice->status = 'paid';
        $invoice->save();
        $this->post($url, $input)->assertSessionHasErrors('payment');
        $this->pay($invoice);
        $staff->active = false;
        $staff->save();
        $this->post($url, $input)->assertSessionHasErrors('staff_id');
        $staff->active = true;
        $staff->save();
        $this->post($url, $input)->assertSessionHasNoErrors();
        $this->assertSame('scheduled', $pickup->fresh()->status);
        $this->assertSame($staff->name, $pickup->fresh()->staff_name);
        $this->post($url, $input)->assertSessionHasErrors('workflow');
        $this->assertDatabaseCount('pickup_events', 4);
    }

    public function test_progress_is_ordered_time_checked_and_requires_completion_note(): void
    {
        Storage::fake('local');
        [$pickup, $owner, $admin, $invoice, $staff] = $this->fixture();
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/jadwal', $this->input($staff))->assertSessionHasNoErrors();
        $url = '/penjemputan/'.$pickup->id.'/proses';
        $this->patch($url, ['status' => 'completed', 'version' => 1, 'note' => 'Selesai', 'foto' => $this->photo()])->assertSessionHasErrors('workflow');
        $this->patch($url, ['status' => 'collecting', 'version' => 1])->assertSessionHasErrors('workflow');
        $this->travel(2)->hours();
        $this->patch($url, ['status' => 'collecting', 'version' => 1])->assertSessionHasNoErrors();
        $this->patch($url, ['status' => 'completed', 'version' => 2])->assertSessionHasErrors('note');
        $this->actingAs($owner)->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Selesai'])->assertForbidden();
        $this->actingAs($admin)->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Tiga kantong diangkut.', 'foto' => $this->photo()])->assertSessionHasNoErrors();
        $this->assertSame('completed', $pickup->fresh()->status);
        $this->assertNotNull($pickup->fresh()->completed_at);
        $this->assertSame('Tiga kantong diangkut.', $pickup->fresh()->completion_note);
        $this->assertDatabaseCount('pickup_events', 6);
        $this->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Ulang', 'foto' => $this->photo()])->assertSessionHasErrors('workflow');
        $this->travelBack();
    }

    public function test_staff_management_is_admin_only_and_exact_time_conflicts_are_rejected(): void
    {
        [$pickup, $owner, $admin, $invoice, $staff] = $this->fixture();
        $this->actingAs($owner)->get('/admin/petugas')->assertForbidden();
        $this->post('/admin/petugas', ['name' => 'Petugas baru'])->assertForbidden();
        $this->actingAs($admin)->post('/admin/petugas', ['name' => 'Petugas baru'])->assertSessionHasNoErrors();
        $this->patch('/admin/petugas/'.$staff->id, ['active' => false])->assertSessionHasNoErrors();
        $this->patch('/admin/petugas/'.$staff->id, ['active' => true])->assertSessionHasNoErrors();
        $input = $this->input($staff);
        $this->post('/penjemputan/'.$pickup->id.'/jadwal', $input)->assertSessionHasNoErrors();
        $second = $pickup->replicate(['number', 'staff_id', 'staff_name', 'scheduled_at']);
        $second->number = 'PJ-SECOND';
        $second->status = 'accepted';
        $second->schedule_version = 0;
        $second->save();
        $secondInvoice = $invoice->replicate(['number', 'paid_payment_id']);
        $secondInvoice->number = 'LS-SECOND';
        $secondInvoice->pickup_request_id = $second->id;
        $secondInvoice->save();
        $this->pay($secondInvoice);
        $this->post('/penjemputan/'.$second->id.'/jadwal', $input)->assertSessionHasErrors('scheduled_at');
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('selesai.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='));
    }

    private function fixture(bool $paid = true): array
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($owner)->post('/penjemputan', ['waste_type' => 'mixed', 'quantity' => '3 kantong', 'location' => 'Banjar', 'description' => 'Mohon diangkut.']);
        $pickup = PickupRequest::firstOrFail();
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 15000, 'note' => 'Biaya angkut', 'version' => 0]);
        $this->actingAs($owner)->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1]);
        $invoice = Tagihan::firstOrFail();
        if ($paid) $this->pay($invoice);
        $staff = new CollectionStaff;
        $staff->name = 'Petugas Banjar';
        $staff->save();
        return [$pickup->fresh(), $owner, $admin, $invoice, $staff];
    }

    private function input(CollectionStaff $staff): array
    {
        return ['staff_id' => $staff->id, 'scheduled_at' => now('Asia/Makassar')->addHour()->format('Y-m-d\TH:i'), 'version' => 0];
    }

    private function pay(Tagihan $invoice): void
    {
        $attempt = new PaymentAttempt;
        $attempt->tagihan_id = $invoice->id;
        $attempt->order_id = 'LS-QA-'.\Illuminate\Support\Str::ulid();
        $attempt->amount = $invoice->amount;
        $attempt->status = 'paid';
        $attempt->environment = 'sandbox';
        $attempt->expires_at = now()->addDay();
        $attempt->paid_at = now();
        $attempt->save();
        $invoice->status = 'paid';
        $invoice->paid_at = now();
        $invoice->payment_environment = 'sandbox';
        $invoice->paid_payment_id = $attempt->id;
        $invoice->save();
    }
}

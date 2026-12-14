<?php

namespace Tests\Feature;

use App\Models\AccountNotice;
use App\Models\CollectionStaff;
use App\Models\PickupRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffPickupFixtures;
use Tests\TestCase;

class WorkerAccessTest extends TestCase
{
    use RefreshDatabase, StaffPickupFixtures;

    public function test_only_admin_creates_unique_staff_accounts_and_passwords_are_hashed(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $staff = new CollectionStaff;
        $staff->name = 'Petugas Banjar';
        $staff->save();
        $input = ['email' => 'worker@example.test', 'password' => 'worker-test-only', 'password_confirmation' => 'worker-test-only', 'is_admin' => true];
        $url = '/admin/petugas/'.$staff->id.'/akun';
        $this->actingAs($owner)->post($url, $input)->assertForbidden();
        $this->actingAs($admin)->post($url, [...$input, 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $this->post($url, $input)->assertRedirect('/admin/petugas');
        $worker = $staff->fresh()->user;
        $this->assertTrue($worker->isStaff());
        $this->assertFalse($worker->is_admin);
        $this->assertTrue(Hash::check('worker-test-only', $worker->password));
        $this->get('/admin/petugas')->assertInertia(fn (Assert $page) => $page->where('staff.0.email', 'worker@example.test')->missing('staff.0.password')->missing('staff.0.user'));
        $this->post($url, [...$input, 'email' => 'worker2@example.test'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 3);
    }

    public function test_login_redirects_to_worker_tasks_and_inactive_accounts_cannot_login_or_keep_sessions(): void
    {
        [$admin, $owner, $worker, $staff] = $this->staffFixture();
        $this->withSession(['url.intended' => '/tagihan'])->post('/masuk', ['email' => $worker->email, 'password' => 'worker-test-only'])->assertRedirect('/petugas');
        $this->get('/petugas')->assertOk();
        $this->get('/')->assertRedirect('/petugas');
        $staff->active = false;
        $staff->save();
        $this->get('/petugas')->assertRedirect('/masuk')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/masuk', ['email' => $worker->email, 'password' => 'worker-test-only'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_worker_only_sees_assigned_tasks_and_photos_without_billing_or_quote_details(): void
    {
        Storage::fake('local');
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        Storage::disk('local')->put('pickup-photos/test.jpg', 'private-evidence');
        $pickup->photo_path = 'pickup-photos/test.jpg';
        $pickup->save();
        [$otherAdmin, $otherOwner, $otherWorker, $otherStaff, $otherPickup] = $this->staffFixture();
        $this->get('/petugas')->assertRedirect('/masuk');
        $this->actingAs($owner)->get('/petugas')->assertForbidden();
        $this->actingAs($worker)->get('/petugas')->assertInertia(fn (Assert $page) => $page->component('Staff/Tasks')->where('tasks.total', 1)->where('tasks.data.0.id', $pickup->id)->where('auth.isStaff', true));
        $this->get('/petugas/tugas/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->component('Staff/Show')->where('task.verified', true)->missing('task.invoice')->missing('task.quote')->missing('task.amount')->missing('task.photo_path'));
        $this->get('/petugas/tugas/'.$pickup->id.'/foto')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/petugas/tugas/'.$otherPickup->id)->assertForbidden();
        $this->get('/petugas/tugas/'.$otherPickup->id.'/foto')->assertForbidden();
        foreach (['/admin', '/admin/tarif', '/admin/petugas', '/tagihan', '/laporan', '/laporan/buat', '/penjemputan', '/penjemputan/buat'] as $path) $this->get($path)->assertForbidden();
        $this->get('/pengaturan')->assertOk();
        $this->get('/notifikasi')->assertOk();
    }

    public function test_only_assigned_active_worker_progresses_task_and_reassignment_revokes_access(): void
    {
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        [$otherAdmin, $otherOwner, $otherWorker, $otherStaff] = $this->staffFixture();
        $url = '/petugas/tugas/'.$pickup->id.'/proses';
        $this->actingAs($otherWorker)->patch($url, ['status' => 'collecting', 'version' => 1])->assertForbidden();
        $this->actingAs($worker)->patch($url, ['status' => 'collecting', 'version' => 1])->assertRedirect('/petugas/tugas/'.$pickup->id);
        $this->assertSame('collecting', $pickup->fresh()->status);
        $this->assertDatabaseHas('pickup_events', ['pickup_request_id' => $pickup->id, 'actor_id' => $worker->id, 'kind' => 'collecting']);
        $this->patch($url, ['status' => 'collecting', 'version' => 1])->assertSessionHasErrors('workflow');
        $pickup->refresh();
        $pickup->status = 'scheduled';
        $pickup->staff_id = $otherStaff->id;
        $pickup->save();
        $this->get('/petugas/tugas/'.$pickup->id)->assertForbidden();
        $this->patch($url, ['status' => 'collecting', 'version' => 2])->assertForbidden();
    }

    public function test_public_signup_cannot_request_staff_role_and_admin_cannot_invoice_staff_as_resident(): void
    {
        [$admin, $owner, $worker] = $this->staffFixture();
        $this->post('/daftar', ['name' => 'Warga', 'email' => 'citizen@example.test', 'password' => 'citizen-test-only', 'password_confirmation' => 'citizen-test-only', 'is_admin' => true, 'is_staff' => true, 'staff_id' => 1])->assertRedirect('/laporan');
        $new = User::where('email', 'citizen@example.test')->firstOrFail();
        $this->assertFalse($new->isStaff());
        $this->assertFalse($new->is_admin);
        $this->actingAs($admin)->post('/tagihan', ['user_id' => $worker->id, 'kind' => 'pickup', 'title' => 'Tidak sah', 'amount' => 10000, 'due_date' => today()->toDateString()])->assertSessionHasErrors('user_id');
        $this->get('/tagihan/buat')->assertInertia(fn (Assert $page) => $page->has('recipients', 2));
    }

    public function test_schedule_sends_private_notification_to_assigned_worker(): void
    {
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $pickup->status = 'accepted';
        $pickup->save();
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/jadwal', ['staff_id' => $staff->id, 'scheduled_at' => now('Asia/Makassar')->addHour()->format('Y-m-d\TH:i'), 'version' => 1])->assertSessionHasNoErrors();
        $notice = AccountNotice::where('user_id', $worker->id)->firstOrFail();
        $this->assertSame('/petugas/tugas/'.$pickup->id, $notice->target);
    }
}

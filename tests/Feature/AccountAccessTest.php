<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_required_to_login_before_accessing_reports(): void
    {
        $this->get('/')->assertOk()->assertSee('Satu akun untuk laporanmu.');
        foreach (['/laporan', '/laporan/buat', '/admin'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        $this->post('/laporan', [])->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke akunmu.');
        $this->get('/daftar')->assertOk()->assertSee('Buat akun pengguna.');
    }

    public function test_registration_hashes_password_and_ignores_admin_fields(): void
    {
        $this->post('/daftar', [
            'name' => 'Warga Banjar', 'email' => 'WARGA@example.test',
            'password' => 'rahasia-pengujian', 'password_confirmation' => 'rahasia-pengujian',
            'is_admin' => true, 'role' => 'admin',
        ])->assertRedirect('/laporan');
        $user = User::firstOrFail();
        $this->assertSame('warga@example.test', $user->email);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('rahasia-pengujian', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertForbidden();
        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/laporan')->assertRedirect('/masuk');
    }

    public function test_duplicate_emails_are_rejected_case_insensitively(): void
    {
        User::factory()->create(['email' => 'Nama@example.test']);
        $this->from('/daftar')->post('/daftar', [
            'name' => 'Warga lain', 'email' => 'NAMA@example.test',
            'password' => 'rahasia-pengujian', 'password_confirmation' => 'rahasia-pengujian',
        ])->assertRedirect('/daftar')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_login_redirects_admin_and_keeps_intended_destination_for_user(): void
    {
        $user = User::factory()->create(['email' => 'warga@example.test']);
        $this->get('/laporan/buat')->assertRedirect('/masuk');
        $this->post('/masuk', ['email' => 'WARGA@example.test', 'password' => 'password'])->assertRedirect('/laporan/buat');
        $this->assertAuthenticatedAs($user);
        $this->post('/keluar');
        $admin = User::factory()->create(['is_admin' => true, 'email' => 'Admin@example.test']);
        $this->post('/masuk', ['email' => 'admin@example.test', 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Dashboard admin');
    }

    public function test_failed_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'warga@example.test']);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/masuk')->post('/masuk', ['email' => 'warga@example.test', 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/masuk', ['email' => 'warga@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/masuk', ['email' => 'warga@example.test', 'password' => 'password'])->assertRedirect('/laporan');
        $this->assertAuthenticated();
    }

    public function test_users_only_see_and_manage_their_own_new_reports(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->report($owner, 'Laporan milik saya');
        $theirs = $this->report($other, 'Laporan pengguna lain');
        $legacy = $this->report(null, 'Laporan lama');
        $this->actingAs($owner);
        $response = $this->get('/laporan');
        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('counts.Baru', 1)
            ->has('reports.data', 1)->where('reports.data.0.id', $mine->id));
        $this->get('/laporan?q=pengguna')->assertOk()->assertDontSee($theirs->judul);
        $this->get('/laporan/'.$theirs->id)->assertForbidden();
        $this->get('/laporan/'.$theirs->id.'/edit')->assertForbidden();
        $input = ['judul' => 'Ganti', 'lokasi' => 'Lokasi', 'deskripsi' => 'Keterangan'];
        $this->put('/laporan/'.$theirs->id, $input)->assertForbidden();
        $this->delete('/laporan/'.$theirs->id)->assertForbidden();
        $this->patch('/laporan/'.$mine->id.'/status', ['status' => 'Ditangani'])->assertForbidden();
        $this->get('/laporan/'.$mine->id)->assertOk()->assertDontSee('Tandai Ditangani');
        $this->put('/laporan/'.$mine->id, $input)->assertRedirect('/laporan/'.$mine->id);
        $mine->status = 'Ditangani';
        $mine->save();
        $this->put('/laporan/'.$mine->id, $input)->assertForbidden();
        $this->delete('/laporan/'.$mine->id)->assertForbidden();
        $this->get('/laporan/'.$mine->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('report.canEdit', false)->where('report.canDelete', false)->where('report.canUpdateStatus', false));
    }

    public function test_report_owner_is_always_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->post('/laporan', [
            'judul' => 'Laporan saya', 'lokasi' => 'Banjar', 'deskripsi' => 'Sampah plastik',
            'user_id' => $other->id, 'status' => 'Selesai',
        ])->assertRedirect('/laporan');
        $this->assertDatabaseHas('laporans', ['user_id' => $user->id, 'status' => 'Baru']);
    }

    public function test_admin_can_manage_all_reports_including_legacy_records(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $report = $this->report($user, 'Laporan warga');
        $legacy = $this->report(null, 'Laporan lama tanpa pemilik');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($legacy->judul)->assertSee($report->judul);
        $this->get('/laporan/'.$legacy->id)->assertOk()->assertSee('Laporan lama tanpa akun');
        $this->patch('/laporan/'.$report->id.'/status', ['status' => 'Ditangani'])->assertRedirect('/laporan');
        $this->assertSame('Ditangani', $report->fresh()->status);
        $this->get('/laporan/'.$report->id.'/edit')->assertOk();
        $this->delete('/laporan/'.$legacy->id)->assertRedirect('/laporan');
    }

    public function test_admin_can_be_created_from_interactive_command(): void
    {
        $this->artisan('app:make-admin')
            ->expectsQuestion('Email admin', 'admin@example.test')
            ->expectsQuestion('Nama admin', 'Pengelola')
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'rahasia-admin-test')
            ->expectsQuestion('Ulangi password admin', 'rahasia-admin-test')
            ->assertSuccessful();
        $admin = User::firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('rahasia-admin-test', $admin->password));
    }

    public function test_admin_command_retries_invalid_name_and_password(): void
    {
        $this->artisan('app:make-admin')
            ->expectsQuestion('Email admin', 'admin-retry@example.test')
            ->expectsQuestion('Nama admin', '')
            ->expectsOutput('Nama admin perlu diisi.')
            ->expectsQuestion('Nama admin', 'Pengelola')
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'abc')
            ->expectsQuestion('Ulangi password admin', 'abc')
            ->expectsOutput('Password minimal 8 karakter.')
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'password-admin-test')
            ->expectsQuestion('Ulangi password admin', 'berbeda')
            ->expectsOutput('Pengulangan password belum sama. Ketik ulang kedua isian password.')
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'password-admin-test')
            ->expectsQuestion('Ulangi password admin', 'password-admin-test')
            ->assertSuccessful();
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(User::firstOrFail()->is_admin);
    }

    private function report(?User $user, string $title): Laporan
    {
        $report = new Laporan;
        $report->judul = $title;
        $report->lokasi = 'Banjar Abian';
        $report->deskripsi = 'Sampah di gerbang.';
        $report->user_id = $user?->id;
        $report->save();

        return $report;
    }
}

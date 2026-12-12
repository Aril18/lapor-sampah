<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_and_private_avatars_require_login(): void
    {
        foreach (['/pengaturan', '/pengaturan/avatar'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        $this->patch('/pengaturan/profil', [])->assertRedirect('/masuk');
        $this->patch('/pengaturan/bahasa', ['locale' => 'en'])->assertRedirect('/masuk');
    }

    public function test_profile_updates_only_signed_in_user_and_preserves_role_and_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $password = $user->password;
        $this->actingAs($user)->patch('/pengaturan/profil', [
            'name' => 'Warga Peduli', 'email' => strtoupper($user->email), 'bio' => 'Peduli banjar.',
            'id' => $other->id, 'user_id' => $other->id, 'is_admin' => true,
            'password' => 'changed-password', 'preferred_locale' => 'en',
        ])->assertRedirect('/pengaturan')->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('Warga Peduli', $user->name);
        $this->assertSame('Peduli banjar.', $user->bio);
        $this->assertSame($password, $user->password);
        $this->assertSame('id', $user->preferred_locale);
        $this->assertFalse($user->is_admin);
        $this->assertSame($other->name, $other->fresh()->name);
        $this->get('/pengaturan')->assertOk()->assertSee('Peduli banjar.')->assertSee('Bahasa tampilan');
    }

    public function test_email_change_requires_current_password_and_rejects_duplicate_ignoring_case(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create(['email' => 'Neighbor@example.test']);
        $input = ['name' => $user->name, 'email' => 'new@example.test'];
        $this->actingAs($user)->from('/pengaturan')->patch('/pengaturan/profil', $input)
            ->assertSessionHasErrorsIn('profile', 'current_password');
        $this->patch('/pengaturan/profil', $input + ['current_password' => 'incorrect'])
            ->assertSessionHasErrorsIn('profile', 'current_password');
        $this->patch('/pengaturan/profil', [
            'name' => $user->name, 'email' => strtoupper($other->email), 'current_password' => 'password',
        ])->assertSessionHasErrorsIn('profile', 'email');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->patch('/pengaturan/profil', $input + ['current_password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_password_autofill_does_not_block_photo_when_email_is_unchanged(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->patch('/pengaturan/profil', [
            'name' => 'Nama baru', 'email' => $user->email,
            'avatar' => $this->photo(), 'current_password' => 'stale-autofilled-password',
        ])->assertRedirect('/pengaturan')->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('Nama baru', $user->name);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('local')->assertExists($user->avatar_path);
    }

    public function test_avatar_upload_replace_remove_and_private_access(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $input = ['name' => $user->name, 'email' => $user->email];
        $this->actingAs($user)->patch('/pengaturan/profil', $input + ['avatar' => $this->photo()])
            ->assertSessionHasNoErrors();
        $first = $user->fresh()->avatar_path;
        $firstUrl = $user->fresh()->avatarUrl();
        Storage::disk('local')->assertExists($first);
        $user->refresh();
        $this->get('/pengaturan/avatar')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->create())->get('/pengaturan/avatar')->assertNotFound();
        $this->actingAs($user)->patch('/pengaturan/profil', $input + ['avatar' => $this->photo()])
            ->assertSessionHasNoErrors();
        $second = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        $this->assertNotSame($firstUrl, $user->fresh()->avatarUrl());
        $this->get('/pengaturan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('profile.avatarUrl', $user->fresh()->avatarUrl())->where('auth.avatarUrl', $user->fresh()->avatarUrl()));
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->patch('/pengaturan/profil', $input + ['remove_avatar' => 1])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($second);
        $user->refresh();
        $this->get('/pengaturan/avatar')->assertNotFound();
    }

    public function test_invalid_profile_and_uploads_preserve_existing_photo(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('avatars/existing.png', 'existing');
        $user = User::factory()->create(['avatar_path' => 'avatars/existing.png']);
        $input = ['name' => $user->name, 'email' => $user->email];
        $this->actingAs($user);
        foreach ([
            ['name' => '', 'avatar' => $this->photo()],
            ['bio' => str_repeat('x', 501)],
            ['avatar' => UploadedFile::fake()->create('large.png', 2049, 'image/png')],
            ['avatar' => UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')],
        ] as $invalid) {
            $this->from('/pengaturan')->patch('/pengaturan/profil', array_merge($input, $invalid))
                ->assertSessionHasErrorsIn('profile');
            $this->assertSame('avatars/existing.png', $user->fresh()->avatar_path);
            $this->assertSame(['avatars/existing.png'], Storage::disk('local')->allFiles('avatars'));
        }
    }

    public function test_language_persists_translates_user_pages_and_leaves_report_data_unchanged(): void
    {
        $user = User::factory()->create();
        $report = new Laporan;
        $report->user_id = $user->id;
        $report->judul = 'Sampah banjar';
        $report->lokasi = 'Banjar Abian';
        $report->deskripsi = 'Daun kering';
        $report->save();
        $this->actingAs($user)->patch('/pengaturan/bahasa', ['locale' => 'en'])
            ->assertRedirect('/pengaturan')->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Language updated successfully.');
        $this->assertSame('en', $user->fresh()->preferred_locale);
        $this->get('/pengaturan')->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('My profile')->assertSee('Display language')->assertSee('Choose profile photo');
        $this->get('/laporan')->assertOk()->assertSee('My reports')->assertSee('In progress')->assertSee('Sampah banjar');
        $this->get('/laporan/buat')->assertOk()->assertSee('Use my location')->assertSee('Report title');
        $this->get('/laporan/'.$report->id)->assertOk()->assertSee('New')->assertSee('Report details');
        $this->assertSame('Baru', $report->fresh()->status);
        $this->assertSame('Sampah banjar', $report->fresh()->judul);
        $this->from('/pengaturan')->patch('/pengaturan/profil', ['email' => $user->email])
            ->assertSessionHasErrorsIn('profile', ['name' => 'The Name field is required.']);
        $this->patch('/pengaturan/bahasa', ['locale' => 'id'])->assertSessionHasNoErrors();
        $this->get('/pengaturan')->assertOk()->assertSee('<html lang="id">', false)->assertSee('Profil saya');
    }

    public function test_invalid_language_is_rejected_and_admin_pages_use_account_language(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'preferred_locale' => 'en']);
        $this->actingAs($admin)->from('/pengaturan')->patch('/pengaturan/bahasa', ['locale' => '../../elsewhere'])
            ->assertSessionHasErrorsIn('preferences', 'locale');
        $this->assertSame('en', $admin->fresh()->preferred_locale);
        $this->get('/admin')->assertOk()->assertSee('Admin dashboard')->assertSee('Registered users');
        $this->get('/pengaturan')->assertOk()->assertSee('Admin');
    }

    public function test_logout_remembers_language_and_next_account_uses_its_own_preference(): void
    {
        $english = User::factory()->create(['preferred_locale' => 'en']);
        $indonesian = User::factory()->create(['preferred_locale' => 'id']);
        $this->actingAs($english)->post('/keluar')->assertSessionHas('locale', 'en');
        $this->get('/masuk')->assertOk()->assertSee('Sign in to your account.');
        $this->post('/masuk', ['email' => $indonesian->email, 'password' => 'password'])->assertRedirect('/laporan');
        $this->get('/pengaturan')->assertOk()->assertSee('Pengaturan akun')->assertSee('<html lang="id">', false);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('avatar.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='
        ));
    }
}

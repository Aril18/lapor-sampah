<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_upload_via_react_updates_shared_avatar_without_exposing_account_secrets(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $photo = UploadedFile::fake()->createWithContent('profil.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='));
        $this->actingAs($user)->withHeaders(['X-Inertia' => 'true'])->post('/pengaturan/profil', [
            '_method' => 'patch', 'name' => 'Profil React', 'email' => $user->email, 'avatar' => $photo,
        ])->assertStatus(303)->assertRedirect('/pengaturan')->assertSessionHasNoErrors();
        $this->withoutHeaders(['X-Inertia'])->get('/pengaturan')->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Edit')->where('profile.name', 'Profil React')->where('profile.avatarUrl', $user->fresh()->avatarUrl())
            ->where('auth.avatarUrl', $user->fresh()->avatarUrl())->has('languages', 5)
            ->missing('profile.password')->missing('profile.remember_token')->missing('profile.avatar_path'));
    }

    public function test_named_error_bags_and_language_tab_survive_react_redirects(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/pengaturan')->withHeaders(['X-Inertia' => 'true'])
            ->patch('/pengaturan/profil', ['name' => $user->name, 'email' => 'changed@example.test', 'current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('profile', 'current_password');
        $this->withoutHeaders(['X-Inertia'])->get('/pengaturan')->assertInertia(fn (Assert $page) => $page
            ->has('errors.profile.current_password')->missing('profile.current_password')->missing('old.current_password'));
        $this->withHeaders(['X-Inertia' => 'true'])->patch('/pengaturan/bahasa', ['locale' => 'ja'])->assertStatus(303);
        $this->withoutHeaders(['X-Inertia'])->get('/pengaturan')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'ja')->where('profile.locale', 'ja')->where('activeTab', 'bahasa'));
    }
}

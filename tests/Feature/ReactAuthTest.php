<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_render_react_pages_with_translations(): void
    {
        $this->get('/masuk')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')->where('locale', 'id')->where('translations.Masuk', 'Masuk')
            ->where('urls.loginStore', route('login.store'))->missing('user')->missing('password'));
        $this->get('/daftar')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Register')->where('urls.registerStore', route('register.store')));
        $this->withSession(['locale' => 'en'])->get('/masuk')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')->where('locale', 'en')->where('translations.Masuk', 'Sign in'));
    }

    public function test_react_login_uses_full_navigation_to_existing_user_and_admin_pages(): void
    {
        foreach ([false => '/laporan', true => '/admin'] as $admin => $destination) {
            $user = User::factory()->create(['is_admin' => (bool) $admin]);
            $this->withHeaders(['X-Inertia' => 'true'])->post('/masuk', [
                'email' => strtoupper($user->email), 'password' => 'password',
            ])->assertStatus(409)->assertHeader('X-Inertia-Location', url($destination));
            $this->assertAuthenticatedAs($user);
            $this->post('/keluar');
            $this->assertGuest();
        }
    }

    public function test_react_login_preserves_intended_destination(): void
    {
        $user = User::factory()->create();
        $this->withSession(['url.intended' => route('settings.edit')])->withHeaders(['X-Inertia' => 'true'])
            ->post('/masuk', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', route('settings.edit'));
    }

    public function test_react_registration_keeps_normal_user_role_and_redirects_to_reports(): void
    {
        $this->withHeaders(['X-Inertia' => 'true'])->post('/daftar', [
            'name' => 'Warga React', 'email' => 'REACT@example.test',
            'password' => 'react-account-test', 'password_confirmation' => 'react-account-test',
            'is_admin' => true,
        ])->assertStatus(409)->assertHeader('X-Inertia-Location', route('laporan.index'));
        $user = User::firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertSame('react@example.test', $user->email);
        $this->assertTrue(Hash::check('react-account-test', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_validation_errors_return_to_react_without_password_in_page_props(): void
    {
        User::factory()->create(['email' => 'react@example.test']);
        $this->from('/masuk')->withHeaders(['X-Inertia' => 'true'])->post('/masuk', [
            'email' => 'react@example.test', 'password' => 'wrong-secret',
        ])->assertRedirect('/masuk')->assertSessionHasErrors('email');
        $this->withoutHeaders(['X-Inertia'])->get('/masuk')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')->where('errors.email', 'Email atau password belum sesuai.')
            ->missing('password')->missing('old.password'));
    }
}

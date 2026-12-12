<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_shares_only_counts_and_user_home_limits_reports_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$owner, $other] as $user) {
            $report = new Laporan;
            $report->user_id = $user->id;
            $report->judul = 'Laporan '.$user->id;
            $report->lokasi = 'Banjar';
            $report->deskripsi = 'Data pribadi pelapor';
            $report->save();
        }
        $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Home')
            ->where('auth', null)->has('latestReports', 0)->where('counts.Baru', 2));
        $this->actingAs($owner)->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('latestReports', 1)->where('latestReports.0.title', 'Laporan '.$owner->id)->where('counts.Baru', 1));
    }

    public function test_each_application_page_uses_a_react_component(): void
    {
        $this->get('/masuk')->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/daftar')->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        foreach (['/' => 'Home', '/admin' => 'Admin/Dashboard', '/laporan' => 'Reports/Index', '/laporan/buat' => 'Reports/Editor', '/pengaturan' => 'Settings/Edit'] as $url => $component) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_react_login_and_logout_redirect_to_inertia_pages_and_clear_history(): void
    {
        $user = User::factory()->create();
        $initial = $this->get('/masuk');
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $initial->inertiaPage()['version']]);
        $this->followingRedirects()->post('/masuk', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertHeader('X-Inertia', 'true')->assertJsonPath('component', 'Reports/Index')
            ->assertJsonPath('props.auth.id', $user->id)->assertJsonPath('clearHistory', true);
        $this->followingRedirects()->post('/keluar')->assertOk()->assertJsonPath('component', 'Home')
            ->assertJsonPath('props.auth', null)->assertJsonPath('clearHistory', true);
        $this->assertGuest();
    }

    public function test_forbidden_application_page_is_rendered_in_react(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/Forbidden')->where('auth.isAdmin', false));
    }
}

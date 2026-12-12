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
}

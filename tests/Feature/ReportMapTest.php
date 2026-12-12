<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_coordinates_are_saved_and_rendered_for_owner_and_admin(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($user)->post('/laporan', $this->input() + [
            'latitude' => '-8.6500123', 'longitude' => '115.2167123',
        ])->assertRedirect('/laporan');
        $laporan = Laporan::firstOrFail();
        $this->assertSame(-8.6500123, $laporan->latitude);
        $this->assertSame(115.2167123, $laporan->longitude);
        $this->get('/laporan/'.$laporan->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports/Show')->where('report.latitude', -8.6500123)->where('report.longitude', 115.2167123));
        $this->actingAs($admin)->get('/laporan/'.$laporan->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('report.longitude', 115.2167123));
        $this->actingAs(User::factory()->create())->get('/laporan/'.$laporan->id)->assertForbidden();
    }

    public function test_invalid_or_incomplete_coordinates_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([
            ['latitude' => 91, 'longitude' => 115],
            ['latitude' => -91, 'longitude' => 115],
            ['latitude' => -8, 'longitude' => 181],
            ['latitude' => -8, 'longitude' => -181],
            ['latitude' => -8],
            ['longitude' => 115],
            ['latitude' => ['invalid'], 'longitude' => 115],
        ] as $coordinates) {
            $this->from('/laporan/buat')->post('/laporan', $this->input() + $coordinates)
                ->assertRedirect('/laporan/buat')->assertSessionHasErrors();
            $this->get('/laporan/buat')->assertOk();
        }
        $this->assertDatabaseCount('laporans', 0);
    }

    public function test_zero_coordinates_are_valid_and_can_be_updated_or_cleared(): void
    {
        $this->actingAs(User::factory()->create())->post('/laporan', $this->input() + [
            'latitude' => 0, 'longitude' => 0,
        ])->assertSessionHasNoErrors();
        $laporan = Laporan::firstOrFail();
        $url = '/laporan/'.$laporan->id;
        $this->assertSame(0.0, $laporan->latitude);
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('report.latitude', 0)->where('report.longitude', 0));
        $this->put($url, $this->input())->assertSessionHasNoErrors();
        $this->assertSame(0.0, $laporan->fresh()->latitude);
        $this->put($url, $this->input() + ['latitude' => -8.5, 'longitude' => 115.1])->assertSessionHasNoErrors();
        $this->assertSame(-8.5, $laporan->fresh()->latitude);
        $this->put($url, $this->input() + ['latitude' => '', 'longitude' => ''])->assertSessionHasNoErrors();
        $this->assertNull($laporan->fresh()->latitude);
        $this->assertNull($laporan->fresh()->longitude);
        $this->get($url)->assertOk()->assertSee('Titik peta belum ditambahkan.');
    }

    public function test_reports_without_coordinates_remain_usable(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/laporan', $this->input())->assertSessionHasNoErrors();
        $laporan = Laporan::firstOrFail();
        $this->assertNull($laporan->latitude);
        $this->get('/laporan/'.$laporan->id)->assertOk()->assertSee('Titik peta belum ditambahkan.');
        $this->get('/laporan/'.$laporan->id.'/edit')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports/Editor')->where('report.latitude', null));
    }

    private function input(): array
    {
        return ['judul' => 'Sampah di dekat balai', 'lokasi' => 'Banjar Abian', 'deskripsi' => 'Botol plastik menumpuk.'];
    }
}

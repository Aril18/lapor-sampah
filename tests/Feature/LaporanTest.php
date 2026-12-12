<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_laporan_can_be_created_read_edited_and_deleted(): void
    {
        $this->get('/laporan/buat')->assertOk()->assertSee('Semua kolom perlu diisi.');
        $input = ['judul' => 'Botol plastik di banjar', 'lokasi' => 'Banjar Abian', 'deskripsi' => 'Botol di dekat gerbang.'];
        $this->post('/laporan', $input)->assertRedirect('/laporan');
        $laporan = Laporan::firstOrFail();
        $this->assertSame('Baru', $laporan->status);
        $this->get('/laporan/'.$laporan->id)->assertOk()->assertSee($input['judul']);
        $this->get('/laporan/'.$laporan->id.'/edit')->assertOk()->assertSee($input['lokasi']);

        $input['lokasi'] = 'Gerbang timur Banjar Abian';
        $this->put('/laporan/'.$laporan->id, $input)->assertRedirect('/laporan/'.$laporan->id);
        $this->assertDatabaseHas('laporans', ['id' => $laporan->id, 'lokasi' => $input['lokasi'], 'status' => 'Baru']);
        $this->delete('/laporan/'.$laporan->id)->assertRedirect('/laporan');
        $this->assertDatabaseMissing('laporans', ['id' => $laporan->id]);
    }

    public function test_invalid_form_returns_indonesian_errors_and_retains_input(): void
    {
        $this->from('/laporan/buat')->post('/laporan', [
            'judul' => 'Laporan yang perlu dilengkapi',
            'lokasi' => '',
            'deskripsi' => '',
        ])->assertRedirect('/laporan/buat')->assertSessionHasErrors(['lokasi', 'deskripsi'])->assertSessionHas('_old_input.judul', 'Laporan yang perlu dilengkapi');
        $this->get('/laporan/buat')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Reports/Editor')->where('errors.lokasi', 'Lokasi perlu diisi.'));
        $this->assertDatabaseCount('laporans', 0);
    }

    public function test_status_must_follow_the_order_and_stale_requests_are_safe(): void
    {
        $laporan = $this->report();
        $url = '/laporan/'.$laporan->id.'/status';
        $this->patch($url, ['status' => 'Selesai'])->assertSessionHasErrors('status');
        $this->assertSame('Baru', $laporan->fresh()->status);
        $this->patch($url, ['status' => 'Ditangani', 'return_to' => 'detail'])
            ->assertRedirect('/laporan/'.$laporan->id)->assertSessionHasNoErrors();
        $this->assertSame('Ditangani', $laporan->fresh()->status);
        $this->patch($url, ['status' => 'Ditangani'])->assertSessionHasErrors('status');
        $this->assertSame('Ditangani', $laporan->fresh()->status);
        $this->patch($url, ['status' => 'Selesai'])->assertRedirect('/laporan');
        $this->assertSame('Selesai', $laporan->fresh()->status);
        $this->patch($url, ['status' => 'Ditangani'])->assertSessionHasErrors('status');
        $this->assertSame('Selesai', $laporan->fresh()->status);
    }

    public function test_search_status_sort_and_pagination_keep_global_counts(): void
    {
        for ($index = 0; $index < 10; $index++) {
            $this->report('Sampah Melati '.$index, 'Ditangani');
        }
        $other = $this->report('Sampah Kenanga', 'Baru');
        $response = $this->get('/laporan?q=Melati&status=Ditangani&sort=terlama');
        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Index')->has('reports.data', 8)->where('reports.data.0.title', 'Sampah Melati 0')
            ->where('reports.total', 10)->where('counts.Baru', 1)->where('counts.Ditangani', 10)
            ->where('filters', ['q' => 'Melati', 'status' => 'Ditangani', 'sort' => 'terlama']));
        $this->get('/laporan?q=Melati&status=Ditangani&sort=terlama&page=2')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('reports.data', 2)
                ->where('reports.data.0.title', 'Sampah Melati 8')->where('reports.currentPage', 2)->where('reports.lastPage', 2));
        $this->get('/laporan?q=TakAda')->assertOk()->assertInertia(fn (Assert $page) => $page->has('reports.data', 0)->where('reports.total', 0));
        $this->get('/laporan/'.$other->id)->assertOk();
    }

    public function test_user_content_is_escaped_and_missing_reports_return_404(): void
    {
        $laporan = $this->report('<script>alert("test")</script>');
        $this->get('/laporan/'.$laporan->id)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('report.title', $laporan->judul))
            ->assertDontSee($laporan->judul, false);
        $this->get('/laporan/999999')->assertNotFound();
    }

    public function test_home_shows_real_counts_and_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSee('Jadi yang pertama peduli.');
        $this->report('Laporan terbaru', 'Selesai');
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home')->where('latestReports.0.title', 'Laporan terbaru')->where('counts.Selesai', 1));
    }

    private function report(string $judul = 'Sampah di balai banjar', string $status = 'Baru'): Laporan
    {
        $laporan = new Laporan;
        $laporan->judul = $judul;
        $laporan->lokasi = 'Jl. Melati, Banjar Abian';
        $laporan->deskripsi = 'Sampah menumpuk di depan gerbang.';
        $laporan->status = $status;
        $laporan->user_id = auth()->id();
        $laporan->save();

        return $laporan;
    }
}

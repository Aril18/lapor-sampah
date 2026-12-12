<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_inertia_report_requests_require_login_and_never_include_other_users_records(): void
    {
        $this->withHeaders(['X-Inertia' => 'true'])->get('/laporan')->assertRedirect('/masuk');
        $owner = User::factory()->create(['preferred_locale' => 'en']);
        $other = User::factory()->create();
        $mine = $this->report($owner, 'Sampah milik saya');
        $this->report($other, 'Rahasia pengguna lain');
        $initial = $this->withoutHeaders(['X-Inertia'])->actingAs($owner)->get('/laporan')->assertOk();
        $initial->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')->where('locale', 'en')->where('auth.id', $owner->id)
                ->where('auth.isAdmin', false)->missing('auth.email')->missing('auth.password')
                ->missing('auth.avatar_path')->missing('auth.remember_token')
                ->has('reports.data', 1)->where('reports.data.0.id', $mine->id)
                ->missing('reports.data.0.user_id')->missing('reports.data.0.photo_path')
                ->missing('reports.data.0.deskripsi')->where('counts.Baru', 1));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $initial->inertiaPage()['version']])
            ->get('/laporan?q=Rahasia')->assertOk()->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Reports/Index')->assertJsonCount(0, 'props.reports.data')
            ->assertJsonPath('props.reports.total', 0)->assertJsonPath('props.counts.Baru', 1)
            ->assertJsonMissingPath('props.auth.password')->assertJsonMissingPath('props.auth.email');
    }

    public function test_admin_sees_all_reports_and_pagination_preserves_search_status_and_sort(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        for ($index = 0; $index < 10; $index++) {
            $this->report($owner, 'Melati '.$index, 'Ditangani');
        }
        $this->report(null, 'Laporan lama');
        $response = $this->actingAs($admin)->get('/laporan?q=Melati&status=Ditangani&sort=terlama');
        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.isAdmin', true)->where('reports.total', 10)->has('reports.data', 8)
            ->where('counts.Baru', 1)->where('counts.Ditangani', 10)->where('counts.Selesai', 0));
        $next = $response->inertiaPage()['props']['reports']['nextUrl'];
        parse_str(parse_url($next, PHP_URL_QUERY), $parameters);
        $this->assertSame(['q' => 'Melati', 'status' => 'Ditangani', 'sort' => 'terlama', 'page' => '2'], $parameters);
        $this->get($next)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('reports.currentPage', 2)->where('reports.data.0.title', 'Melati 8')->where('reports.nextUrl', null));
        $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('reports.total', 11));
    }

    public function test_latest_oldest_and_recently_updated_orders_are_applied_on_server(): void
    {
        $owner = User::factory()->create();
        $oldest = $this->report($owner, 'Laporan pertama');
        $this->travel(1)->hours();
        $newest = $this->report($owner, 'Laporan kedua');
        $this->travel(1)->hours();
        $oldest->deskripsi = 'Diperbarui setelah laporan kedua.';
        $oldest->save();
        $this->actingAs($owner);
        foreach (['terbaru' => $newest->id, 'terlama' => $oldest->id, 'diperbarui' => $oldest->id] as $sort => $expected) {
            $this->get('/laporan?sort='.$sort)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('reports.data.0.id', $expected));
        }
    }

    public function test_invalid_filters_return_validation_errors_to_the_react_list(): void
    {
        $this->actingAs(User::factory()->create())->from('/laporan')->get('/laporan?'.http_build_query([
            'q' => str_repeat('x', 256), 'status' => 'Tidak dikenal', 'sort' => 'sql', 'page' => '-1',
        ]))->assertRedirect('/laporan')->assertSessionHasErrors(['q', 'status', 'sort', 'page']);
        $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Index')->has('errors.q')->has('errors.status')->has('errors.sort')->has('errors.page'));
    }

    public function test_blade_form_redirect_displays_success_once_and_out_of_range_pages_are_safe(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/laporan', [
            'judul' => 'Laporan baru', 'lokasi' => 'Banjar Abian', 'deskripsi' => 'Sampah plastik.',
        ])->assertRedirect('/laporan');
        $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Laporan berhasil dikirim. Kamu bisa memantau statusnya di sini.')
            ->where('reports.total', 1)->where('reports.data.0.photoUrl', null));
        $this->get('/laporan?page=99')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', null)->has('reports.data', 0)->where('reports.total', 1)->where('reports.currentPage', 99));
    }

    private function report(?User $owner, string $title, string $status = 'Baru'): Laporan
    {
        $report = new Laporan;
        $report->user_id = $owner?->id;
        $report->judul = $title;
        $report->lokasi = 'Banjar Abian';
        $report->deskripsi = 'Sampah plastik menumpuk.';
        $report->status = $status;
        $report->save();

        return $report;
    }
}

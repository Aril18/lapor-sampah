<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactReportDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_shares_only_authorized_fields_and_permissions(): void
    {
        $owner = User::factory()->create();
        $report = $this->report($owner);
        $this->actingAs($owner)->get('/laporan/'.$report->id)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Show')->where('report.canEdit', true)->where('report.canDelete', true)
            ->where('report.canUpdateStatus', false)->where('report.nextStatus', 'Ditangani')
            ->where('report.author', null)->where('report.latitude', -8.65)
            ->missing('report.photo_path')->missing('report.user_id')->missing('report.user.email'));
        $this->actingAs(User::factory()->create())->get('/laporan/'.$report->id)->assertForbidden();
        $report->status = 'Ditangani';
        $report->save();
        $this->actingAs($owner)->get('/laporan/'.$report->id)->assertInertia(fn (Assert $page) => $page
            ->where('report.canEdit', false)->where('report.canDelete', false));
    }

    public function test_react_status_and_delete_actions_redirect_without_losing_authorization(): void
    {
        $owner = User::factory()->create();
        $report = $this->report($owner);
        $this->actingAs($owner)->withHeaders(['X-Inertia' => 'true'])
            ->patch('/laporan/'.$report->id.'/status', ['status' => 'Ditangani'])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Ditangani', 'Selesai'] as $status) {
            $this->patch('/laporan/'.$report->id.'/status', ['status' => $status, 'return_to' => 'detail'])
                ->assertStatus(303)->assertRedirect('/laporan/'.$report->id)->assertSessionHasNoErrors();
            $this->assertSame($status, $report->fresh()->status);
        }
        $this->delete('/laporan/'.$report->id)->assertStatus(303)->assertRedirect('/laporan');
        $this->assertDatabaseMissing('laporans', ['id' => $report->id]);
    }

    private function report(User $owner): Laporan
    {
        $report = new Laporan;
        $report->user_id = $owner->id;
        $report->judul = 'Sampah di balai banjar';
        $report->lokasi = 'Banjar Abian';
        $report->deskripsi = 'Botol plastik.';
        $report->latitude = -8.65;
        $report->longitude = 115.21;
        $report->save();
        return $report;
    }
}

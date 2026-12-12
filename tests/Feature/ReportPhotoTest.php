<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_and_view_photo_and_only_admin_can_also_access_it(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/laporan', $this->input() + ['foto' => $this->photo()])
            ->assertRedirect('/laporan')->assertSessionHasNoErrors();
        $report = Laporan::firstOrFail();
        Storage::disk('local')->assertExists($report->photo_path);
        $this->get('/laporan/'.$report->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('report.photoUrl', $report->photoUrl()));
        $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('reports.data.0.photoUrl', $report->photoUrl()));
        $this->get($report->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->create())->get($report->photoUrl())->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get($report->photoUrl())->assertOk();
        auth()->logout();
        $this->get($report->photoUrl())->assertRedirect('/masuk');
    }

    public function test_edit_can_keep_replace_and_remove_photo_without_leaving_old_files(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->post('/laporan', $this->input() + ['foto' => $this->photo()]);
        $report = Laporan::firstOrFail();
        $first = $report->photo_path;
        $url = '/laporan/'.$report->id;
        $this->put($url, $this->input())->assertSessionHasNoErrors();
        $this->assertSame($first, $report->fresh()->photo_path);
        $firstUrl = $report->photoUrl();
        $this->put($url, $this->input() + ['foto' => $this->photo()])->assertSessionHasNoErrors();
        $report->refresh();
        $this->assertNotSame($first, $report->photo_path);
        $this->assertNotSame($firstUrl, $report->photoUrl());
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($report->photo_path);
        $second = $report->photo_path;
        $this->put($url, $this->input() + ['remove_photo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($report->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
        $this->get($url.'/foto')->assertNotFound();
    }

    public function test_deleting_report_deletes_its_private_photo(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->post('/laporan', $this->input() + ['foto' => $this->photo()]);
        $report = Laporan::firstOrFail();
        $this->delete('/laporan/'.$report->id)->assertRedirect('/laporan');
        $this->assertDatabaseMissing('laporans', ['id' => $report->id]);
        Storage::disk('local')->assertMissing($report->photo_path);
    }

    public function test_invalid_uploads_do_not_replace_existing_evidence(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->post('/laporan', $this->input() + ['foto' => $this->photo()]);
        $report = Laporan::firstOrFail();
        $invalidPath = tempnam(sys_get_temp_dir(), 'lapor-invalid-');
        file_put_contents($invalidPath, 'This is not an image.');
        try {
            foreach ([
                UploadedFile::fake()->create('large.png', 2049, 'image/png'),
                UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
                new UploadedFile($invalidPath, 'fake.jpg', null, UPLOAD_ERR_OK, true),
            ] as $file) {
                $this->from('/laporan/'.$report->id.'/edit')->put('/laporan/'.$report->id, $this->input() + ['foto' => $file])
                    ->assertSessionHasErrors('foto');
                $this->assertSame($report->photo_path, $report->fresh()->photo_path);
                $this->assertCount(1, Storage::disk('local')->allFiles('report-photos'));
            }
        } finally {
            unlink($invalidPath);
        }
    }

    public function test_user_cannot_change_evidence_of_others_or_processed_reports(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->actingAs($owner)->post('/laporan', $this->input() + ['foto' => $this->photo()]);
        $report = Laporan::firstOrFail();
        $this->actingAs(User::factory()->create())->put('/laporan/'.$report->id, $this->input() + ['foto' => $this->photo()])
            ->assertForbidden();
        $report->status = 'Ditangani';
        $report->save();
        $this->actingAs($owner)->put('/laporan/'.$report->id, $this->input() + ['remove_photo' => 1])->assertForbidden();
        $this->assertCount(1, Storage::disk('local')->allFiles('report-photos'));
        $this->assertSame($report->photo_path, $report->fresh()->photo_path);
    }

    public function test_reports_without_photos_and_manual_path_values_remain_safe(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())->post('/laporan', $this->input() + ['photo_path' => '../private-file'])
            ->assertSessionHasNoErrors();
        $report = Laporan::firstOrFail();
        $this->assertNull($report->photo_path);
        $this->get('/laporan/'.$report->id)->assertOk()->assertSee('Belum ada foto bukti pada laporan ini.');
        $this->get('/laporan/'.$report->id.'/foto')->assertNotFound();
        $this->get('/laporan/'.$report->id.'/edit')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports/Editor')->where('report.photoUrl', null));
    }

    private function input(): array
    {
        return ['judul' => 'Sampah di banjar', 'lokasi' => 'Banjar Abian', 'deskripsi' => 'Botol plastik menumpuk.'];
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('evidence.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='
        ));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReactReportEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_editor_can_create_edit_and_remove_evidence_using_multipart_method_spoofing(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/laporan/buat')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports/Editor')->where('report', null));
        $input = ['judul' => 'Sampah React', 'lokasi' => 'Banjar', 'deskripsi' => 'Botol plastik', 'latitude' => '-8.65', 'longitude' => '115.21'];
        $photo = UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='));
        $this->withHeaders(['X-Inertia' => 'true'])->post('/laporan', $input + ['foto' => $photo])->assertRedirect('/laporan');
        $report = Laporan::firstOrFail();
        $path = $report->photo_path;
        Storage::disk('local')->assertExists($path);
        $this->withoutHeaders(['X-Inertia'])->get('/laporan/'.$report->id.'/edit')->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Editor')->where('report.id', $report->id)->where('report.photoUrl', $report->photoUrl())->missing('report.photo_path'));
        $this->withHeaders(['X-Inertia' => 'true'])->post('/laporan/'.$report->id, $input + ['_method' => 'put', 'remove_photo' => '1'])
            ->assertStatus(303)->assertRedirect('/laporan/'.$report->id);
        $this->assertNull($report->fresh()->photo_path);
        Storage::disk('local')->assertMissing($path);
    }
}

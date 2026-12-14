<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffPickupFixtures;
use Tests\TestCase;

class PickupCompletionPhotoTest extends TestCase
{
    use RefreshDatabase, StaffPickupFixtures;

    public function test_assigned_worker_completes_with_photo_and_only_authorized_accounts_see_proof(): void
    {
        Storage::fake('local');
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $url = '/petugas/tugas/'.$pickup->id.'/proses';
        $this->actingAs($worker)->patch($url, ['status' => 'collecting', 'version' => 1])->assertSessionHasNoErrors();
        $this->post($url, ['_method' => 'patch', 'status' => 'completed', 'version' => 2, 'note' => 'Tiga kantong telah diangkut.', 'foto' => $this->photo()])->assertRedirect('/petugas/tugas/'.$pickup->id);
        $pickup->refresh();
        $this->assertSame('completed', $pickup->status);
        $this->assertNotNull($pickup->completed_at);
        Storage::disk('local')->assertExists($pickup->completion_photo_path);
        $this->get('/petugas/tugas/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->where('task.completionPhotoUrl', route('worker.completion-photo', $pickup))->missing('task.completion_photo_path'));
        $this->get('/petugas/tugas/'.$pickup->id.'/bukti')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($owner)->get('/penjemputan/'.$pickup->id.'/bukti')->assertOk();
        $this->get('/penjemputan/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->where('pickup.completionPhotoUrl', route('pickups.completion-photo', $pickup))->missing('pickup.completion_photo_path'));
        $this->actingAs($admin)->get('/penjemputan/'.$pickup->id.'/bukti')->assertOk();
        $this->actingAs(User::factory()->create())->get('/penjemputan/'.$pickup->id.'/bukti')->assertForbidden();
        [$otherAdmin, $otherOwner, $otherWorker] = $this->staffFixture();
        $this->actingAs($otherWorker)->get('/petugas/tugas/'.$pickup->id.'/bukti')->assertForbidden();
        $this->post('/keluar');
        $this->get('/penjemputan/'.$pickup->id.'/bukti')->assertRedirect('/masuk');
    }

    public function test_photo_is_required_validated_and_no_files_are_saved_when_validation_fails(): void
    {
        Storage::fake('local');
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $this->actingAs($worker)->patch('/petugas/tugas/'.$pickup->id.'/proses', ['status' => 'collecting', 'version' => 1]);
        $url = '/petugas/tugas/'.$pickup->id.'/proses';
        $data = ['status' => 'completed', 'version' => 2, 'note' => 'Selesai.'];
        $this->patch($url, $data)->assertSessionHasErrors('foto');
        $this->patch($url, [...$data, 'foto' => UploadedFile::fake()->create('malicious.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('foto');
        $this->patch($url, [...$data, 'foto' => $this->photo()->size(2049)])->assertSessionHasErrors('foto');
        $this->assertSame('collecting', $pickup->fresh()->status);
        $this->assertCount(0, Storage::disk('local')->allFiles('pickup-completion-photos'));
        $this->assertNull($pickup->fresh()->completion_photo_path);
    }

    public function test_rejected_or_repeated_completion_cleans_uploaded_file_and_preserves_original_evidence(): void
    {
        Storage::fake('local');
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $url = '/petugas/tugas/'.$pickup->id.'/proses';
        $this->actingAs($worker)->patch($url, ['status' => 'completed', 'version' => 1, 'note' => 'Loncat status', 'foto' => $this->photo()])->assertSessionHasErrors('workflow');
        $this->assertCount(0, Storage::disk('local')->allFiles('pickup-completion-photos'));
        $this->patch($url, ['status' => 'collecting', 'version' => 1]);
        $this->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Selesai', 'foto' => $this->photo()])->assertSessionHasNoErrors();
        $original = $pickup->fresh()->completion_photo_path;
        $this->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Ubah', 'foto' => $this->photo()])->assertSessionHasErrors('workflow');
        $this->assertCount(1, Storage::disk('local')->allFiles('pickup-completion-photos'));
        $this->assertSame($original, $pickup->fresh()->completion_photo_path);
        Storage::disk('local')->assertExists($original);
    }

    public function test_payment_review_blocks_completion_and_cleans_proof_upload(): void
    {
        Storage::fake('local');
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $url = '/petugas/tugas/'.$pickup->id.'/proses';
        $this->actingAs($worker)->patch($url, ['status' => 'collecting', 'version' => 1]);
        $invoice = $pickup->invoice;
        $invoice->status = 'review';
        $invoice->save();
        $this->patch($url, ['status' => 'completed', 'version' => 2, 'note' => 'Selesai', 'foto' => $this->photo()])->assertSessionHasErrors('payment');
        $this->assertSame('collecting', $pickup->fresh()->status);
        $this->assertCount(0, Storage::disk('local')->allFiles('pickup-completion-photos'));
    }

    public function test_legacy_completed_pickups_without_evidence_remain_viewable_without_public_file(): void
    {
        [$admin, $owner, $worker, $staff, $pickup] = $this->staffFixture();
        $pickup->status = 'completed';
        $pickup->save();
        $this->actingAs($owner)->get('/penjemputan/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->where('pickup.completionPhotoUrl', null));
        $this->get('/penjemputan/'.$pickup->id.'/bukti')->assertNotFound();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('selesai.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9d8AAAAASUVORK5CYII='));
    }
}

<?php

namespace Tests\Feature;

use App\Models\PickupRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PickupRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_belongs_to_authenticated_resident_and_photo_is_private(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->post('/penjemputan', $this->input())->assertRedirect('/masuk');
        $this->actingAs($owner)->post('/penjemputan', [...$this->input(), 'user_id' => $other->id, 'status' => 'completed', 'amount' => 1, 'foto' => UploadedFile::fake()->createWithContent('sampah.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aRZkAAAAASUVORK5CYII='))])->assertRedirect();
        $pickup = PickupRequest::firstOrFail();
        $this->assertSame($owner->id, $pickup->user_id);
        $this->assertSame('submitted', $pickup->status);
        $this->assertDatabaseCount('tagihans', 0);
        Storage::disk('local')->assertExists($pickup->photo_path);
        $this->get('/penjemputan/'.$pickup->id.'/foto')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/penjemputan/'.$pickup->id)->assertInertia(fn (Assert $page) => $page->component('Pickups/Show')->missing('pickup.photo_path'));
        $this->actingAs($other)->get('/penjemputan/'.$pickup->id)->assertForbidden();
        $this->get('/penjemputan/'.$pickup->id.'/foto')->assertForbidden();
        $this->get('/penjemputan')->assertInertia(fn (Assert $page) => $page->where('items.total', 0));
        $this->actingAs($admin)->get('/penjemputan/'.$pickup->id)->assertOk();
        $this->post('/penjemputan', $this->input())->assertForbidden();
    }

    public function test_coordinates_upload_and_waste_type_are_validated(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/penjemputan', [...$this->input(), 'latitude' => 91, 'longitude' => 10])->assertSessionHasErrors('latitude');
        $this->post('/penjemputan', [...$this->input(), 'latitude' => -8.6])->assertSessionHasErrors('longitude');
        $this->post('/penjemputan', [...$this->input(), 'waste_type' => 'invalid', 'foto' => UploadedFile::fake()->create('data.txt', 1, 'text/plain')])->assertSessionHasErrors(['waste_type', 'foto']);
        $this->assertDatabaseCount('pickup_requests', 0);
    }

    private function input(): array
    {
        return ['waste_type' => 'mixed', 'quantity' => '3 kantong', 'location' => 'Balai banjar', 'description' => 'Sampah rumah tangga.'];
    }
}

<?php

namespace Tests\Feature;

use App\Models\AccountNotice;
use App\Models\PickupRequest;
use App\Models\User;
use App\Services\AccountNotices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_notices_are_private_idempotent_and_reading_only_affects_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(AccountNotices::class);
        $service->send($owner->id, 'qa:1', 'Pesan uji', [], '/tagihan');
        $service->send($owner->id, 'qa:1', 'Pesan uji', [], '/tagihan');
        $service->send($other->id, 'qa:1', 'Pesan pribadi', [], '/penjemputan');
        $notice = AccountNotice::where('user_id', $owner->id)->firstOrFail();
        $otherNotice = AccountNotice::where('user_id', $other->id)->firstOrFail();
        $this->assertDatabaseCount('account_notices', 2);
        $this->get('/notifikasi')->assertRedirect('/masuk');
        $this->actingAs($owner)->get('/notifikasi')->assertInertia(fn (Assert $page) => $page->component('Notices/Index')->has('notices.data', 1)->where('unreadNoticeCount', 1));
        $this->patch('/notifikasi/'.$otherNotice->id.'/baca')->assertNotFound();
        $this->patch('/notifikasi/'.$notice->id.'/baca')->assertRedirect('/notifikasi');
        $this->get('/notifikasi?unread=1')->assertInertia(fn (Assert $page) => $page->has('notices.data', 0)->where('unreadNoticeCount', 0));
        $service->send($owner->id, 'qa:2', 'Pesan lain', [], '/tagihan');
        $this->patch('/notifikasi/baca-semua')->assertSessionHasNoErrors();
        $this->assertSame(0, AccountNotice::where('user_id', $owner->id)->whereNull('read_at')->count());
        $this->assertNull($otherNotice->fresh()->read_at);
    }

    public function test_pickup_events_notify_correct_recipients_and_rollbacks_leave_no_notices(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($owner)->post('/penjemputan', ['waste_type' => 'mixed', 'quantity' => '3 kantong', 'location' => 'Banjar', 'description' => 'Mohon diangkut']);
        $pickup = PickupRequest::firstOrFail();
        $this->assertSame(1, AccountNotice::where('user_id', $admin->id)->count());
        $this->assertSame(0, AccountNotice::where('user_id', $owner->id)->count());
        $this->actingAs($admin)->post('/penjemputan/'.$pickup->id.'/penawaran', ['amount' => 15000, 'note' => 'Angkut', 'version' => 0]);
        $this->assertSame(1, AccountNotice::where('user_id', $owner->id)->count());
        $this->actingAs($owner)->post('/penjemputan/'.$pickup->id.'/persetujuan', ['decision' => 'accept', 'version' => 1]);
        $this->assertSame(2, AccountNotice::where('user_id', $owner->id)->count());
        $this->assertSame(2, AccountNotice::where('user_id', $admin->id)->count());
        $count = AccountNotice::count();
        try {
            DB::transaction(function () use ($pickup) {
                $pickup->status = 'completed';
                $pickup->save();
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {}
        $this->assertSame($count, AccountNotice::count());
    }
}

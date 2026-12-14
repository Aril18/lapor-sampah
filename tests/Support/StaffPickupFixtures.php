<?php

namespace Tests\Support;

use App\Models\CollectionStaff;
use App\Models\PaymentAttempt;
use App\Models\PickupRequest;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Str;

trait StaffPickupFixtures
{
    protected function staffFixture(): array
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $worker = User::factory()->create(['password' => 'worker-test-only']);
        $staff = new CollectionStaff;
        $staff->name = $worker->name;
        $staff->user_id = $worker->id;
        $staff->save();
        $pickup = new PickupRequest;
        $pickup->user_id = $owner->id;
        $pickup->number = 'PJ-TEST-'.Str::ulid();
        $pickup->waste_type = 'mixed';
        $pickup->quantity = '3 kantong';
        $pickup->location = 'Balai banjar';
        $pickup->description = 'Tugas pengujian.';
        $pickup->status = 'scheduled';
        $pickup->quoted_amount = 18000;
        $pickup->quote_version = 1;
        $pickup->staff_id = $staff->id;
        $pickup->staff_name = $staff->name;
        $pickup->scheduled_at = now()->subMinutes(10);
        $pickup->schedule_version = 1;
        $pickup->save();
        $invoice = new Tagihan;
        $invoice->number = 'LS-TEST-'.Str::ulid();
        $invoice->user_id = $owner->id;
        $invoice->created_by = $admin->id;
        $invoice->kind = 'pickup';
        $invoice->title = 'Penjemputan pengujian';
        $invoice->amount = 18000;
        $invoice->pickup_request_id = $pickup->id;
        $invoice->due_date = today()->addDay();
        $invoice->save();
        $payment = new PaymentAttempt;
        $payment->tagihan_id = $invoice->id;
        $payment->order_id = 'LS-PAY-TEST-'.Str::ulid();
        $payment->environment = 'sandbox';
        $payment->amount = 18000;
        $payment->status = 'paid';
        $payment->paid_at = now();
        $payment->expires_at = now()->addDay();
        $payment->save();
        $invoice->status = 'paid';
        $invoice->paid_payment_id = $payment->id;
        $invoice->paid_at = now();
        $invoice->payment_environment = 'sandbox';
        $invoice->save();
        return [$admin, $owner, $worker, $staff, $pickup];
    }
}

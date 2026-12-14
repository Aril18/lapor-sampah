<?php

namespace App\Observers;

use App\Models\PickupRequest;
use App\Services\AccountNotices;

class PickupNoticeObserver
{
    public function __construct(private AccountNotices $notices) {}

    public function created(PickupRequest $pickup): void
    {
        $this->notices->admins('pickup:'.$pickup->id.':new', 'Pengajuan penjemputan baru: :number.', ['number' => $pickup->number], route('pickups.show', $pickup, false));
    }

    public function updated(PickupRequest $pickup): void
    {
        $key = 'pickup:'.$pickup->id.':';
        $params = ['number' => $pickup->number];
        $url = route('pickups.show', $pickup, false);
        if ($pickup->wasChanged('quote_version')) {
            $this->notices->send($pickup->user_id, $key.'quote:'.$pickup->quote_version, 'Penawaran biaya tersedia untuk :number.', $params, $url);
        }
        if ($pickup->wasChanged('schedule_version') && $pickup->status === 'scheduled') {
            $this->notices->send($pickup->user_id, $key.'schedule:'.$pickup->schedule_version, 'Jadwal penjemputan :number diperbarui.', $params, $url);
            $assigned = \App\Models\CollectionStaff::query()->find($pickup->staff_id);
            if ($assigned?->user_id) $this->notices->send($assigned->user_id, $key.'task:'.$pickup->schedule_version,
                'Tugas penjemputan :number ditetapkan kepadamu.', $params, route('worker.show', $pickup, false));
            if ($pickup->wasChanged('staff_id') && $pickup->getOriginal('staff_id')) {
                $previous = \App\Models\CollectionStaff::query()->find($pickup->getOriginal('staff_id'));
                if ($previous?->user_id) $this->notices->send($previous->user_id, $key.'reassign:'.$pickup->schedule_version,
                    'Tugas penjemputan :number dialihkan ke petugas lain.', $params, route('worker.index', [], false));
            }
        }
        if ($pickup->wasChanged('status') && in_array($pickup->status, ['accepted', 'cancelled'], true)) {
            $message = $pickup->status === 'accepted' ? 'Biaya penjemputan :number disetujui warga.' : 'Pengajuan penjemputan :number dibatalkan.';
            $this->notices->admins($key.$pickup->status, $message, $params, $url);
        }
        if ($pickup->wasChanged('status') && in_array($pickup->status, ['collecting', 'completed'], true)) {
            $message = $pickup->status === 'collecting' ? 'Penjemputan :number sedang berlangsung.' : 'Penjemputan :number selesai.';
            $this->notices->send($pickup->user_id, $key.$pickup->status, $message, $params, $url);
            if ($pickup->status === 'completed') $this->notices->admins($key.'completed-admin', $message, $params, $url);
        }
    }
}

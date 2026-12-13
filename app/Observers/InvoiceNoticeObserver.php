<?php

namespace App\Observers;

use App\Models\Tagihan;
use App\Services\AccountNotices;

class InvoiceNoticeObserver
{
    public function __construct(private AccountNotices $notices) {}

    public function created(Tagihan $invoice): void
    {
        $this->notices->send($invoice->user_id, 'invoice:'.$invoice->id.':new', 'Tagihan baru tersedia: :number.', ['number' => $invoice->number], route('billing.show', $invoice, false));
    }

    public function updated(Tagihan $invoice): void
    {
        if (! $invoice->wasChanged('status')) return;
        $params = ['number' => $invoice->number];
        $url = route('billing.show', $invoice, false);
        $key = 'invoice:'.$invoice->id.':'.$invoice->status;
        if ($invoice->status === 'paid' && $invoice->paid_payment_id) {
            $this->notices->send($invoice->user_id, $key, 'Pembayaran tagihan :number terverifikasi.', $params, $url);
            $this->notices->admins($key, 'Pembayaran tagihan :number terverifikasi.', $params,
                $invoice->pickup_request_id ? route('pickups.show', $invoice->pickup_request_id, false) : $url);
        } elseif ($invoice->status === 'review') {
            $this->notices->send($invoice->user_id, $key, 'Pembayaran tagihan :number perlu ditinjau.', $params, $url);
            $this->notices->admins($key, 'Pembayaran tagihan :number perlu ditinjau.', $params, $url);
        } elseif ($invoice->status === 'cancelled') {
            $this->notices->send($invoice->user_id, $key, 'Tagihan :number dibatalkan.', $params, $url);
        }
    }
}

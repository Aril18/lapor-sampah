<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    protected function casts(): array
    {
        return ['tagihan_id' => 'integer', 'amount' => 'integer', 'active_key' => 'integer',
            'expires_at' => 'datetime', 'checked_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }
}

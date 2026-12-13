<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    public const STATUSES = ['unpaid', 'paid', 'cancelled', 'review'];
    protected $attributes = ['status' => 'unpaid'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'created_by' => 'integer', 'amount' => 'integer', 'paid_payment_id' => 'integer', 'pickup_request_id' => 'integer',
            'due_date' => 'date', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function pickupRequest(): BelongsTo { return $this->belongsTo(PickupRequest::class); }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function paidPayment(): BelongsTo
    {
        return $this->belongsTo(PaymentAttempt::class, 'paid_payment_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->is_admin) $query->where('user_id', $user->id);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_date->lt(today('Asia/Makassar'));
    }
}

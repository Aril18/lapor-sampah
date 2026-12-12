<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tagihan extends Model
{
    protected $attributes = ['status' => 'unpaid'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'created_by' => 'integer', 'amount' => 'integer',
            'due_date' => 'date', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

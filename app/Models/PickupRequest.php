<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupRequest extends Model
{
    public const TYPES = ['organic', 'recyclable', 'mixed', 'bulky'];
    public const STATUSES = ['submitted', 'quoted', 'accepted', 'cancelled', 'scheduled', 'collecting', 'completed'];
    protected $attributes = ['status' => 'submitted'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'latitude' => 'float', 'longitude' => 'float', 'quoted_amount' => 'integer', 'quote_version' => 'integer'];
    }

    public function invoice(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(Tagihan::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->is_admin) $query->where('user_id', $user->id);
    }
}

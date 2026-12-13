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
        return ['user_id' => 'integer', 'latitude' => 'float', 'longitude' => 'float', 'quoted_amount' => 'integer', 'quote_version' => 'integer', 'schedule_version' => 'integer', 'staff_id' => 'integer', 'scheduled_at' => 'datetime', 'collected_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(PickupEvent::class); }

    public function recordEvent(string $kind, ?int $actorId, array $details = []): void
    {
        $event = new PickupEvent;
        $event->pickup_request_id = $this->id;
        $event->actor_id = $actorId;
        $event->kind = $kind;
        $event->details = $details;
        $event->save();
    }

    public function invoice(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(Tagihan::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->is_admin) $query->where('user_id', $user->id);
    }
}

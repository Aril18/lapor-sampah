<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected function casts(): array
    {
        return ['user_id' => 'integer', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? route('laporan.photo', ['laporan' => $this, 'v' => substr(hash('sha256', $this->photo_path), 0, 16)])
            : null;
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->is_admin) {
            $query->where('user_id', $user->id);
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionStaff extends Model
{
    protected $table = 'collection_staff';
    protected $attributes = ['active' => true];
    protected function casts(): array { return ['active' => 'boolean', 'user_id' => 'integer']; }
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class); }
}

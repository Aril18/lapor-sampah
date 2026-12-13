<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountNotice extends Model
{
    protected function casts(): array { return ['parameters' => 'array', 'read_at' => 'datetime']; }
}

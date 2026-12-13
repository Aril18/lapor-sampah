<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceTariff extends Model
{
    public const AMOUNTS = ['monthly_amount', 'organic_amount', 'recyclable_amount', 'mixed_amount', 'bulky_amount'];
    protected function casts(): array { return array_fill_keys([...self::AMOUNTS, 'version'], 'integer'); }
    public static function current(): self { return self::query()->find(1) ?? new self; }
    public function values(): array { return [...$this->only(self::AMOUNTS), 'note' => $this->note ?? '', 'version' => $this->version ?? 0]; }
}

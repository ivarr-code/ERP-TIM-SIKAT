<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = ['code', 'name', 'type', 'address', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'warehouse' => 'Gudang Pusat',
            'store' => 'Toko Pusat',
            'branch' => 'Cabang',
            'event' => 'Event / Pameran',
            default => strtoupper($this->type),
        };
    }

    public function defaultChannel(): string
    {
        return match ($this->type) {
            'branch' => 'BRANCH',
            'event' => 'EVENT',
            default => 'STORE',
        };
    }
}

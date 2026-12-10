<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'category_code',
        'base_uom',
        'alt_uom',
        'has_dual_uom',
        'metal_type',
        'purity',
        'standard_weight_gram',
        'making_charge',
        'stone_value',
        'min_stock',
        'standard_cost',
        'description',
    ];

    protected $casts = [
        'has_dual_uom' => 'boolean',
        'purity' => 'integer',
        'standard_weight_gram' => 'float',
        'making_charge' => 'float',
        'stone_value' => 'float',
        'min_stock' => 'float',
        'standard_cost' => 'float',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(MaterialBatch::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'RM' => 'Raw Material (Bahan Baku)',
            'SC' => 'Semi-Component (Komponen)',
            'FG' => 'Finished Goods (Perhiasan Jadi)',
            default => $this->type,
        };
    }

    public function karatLabel(): string
    {
        return match ($this->purity) {
            999 => '24K (999)',
            925 => 'Sterling 925',
            750 => '18K (750)',
            700 => '16K (700)',
            585 => '14K (585)',
            375 => '9K (375)',
            0 => 'Non-Logam',
            default => (string) $this->purity,
        };
    }

    public function serialPuritySegment(): string
    {
        if ($this->purity > 0) {
            return (string) $this->purity;
        }
        $parts = explode('-', $this->code);

        return strtoupper($parts[2] ?? '000');
    }
}

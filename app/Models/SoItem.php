<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoItem extends Model
{
    protected $fillable = [
        'so_id',
        'material_id',
        'batch_id',
        'qty',
        'alt_qty',
        'weight_gram',
        'purity',
        'metal_price_per_gram',
        'making_charge',
        'stone_value',
        'unit_price',
        'subtotal',
        'available_qty_at_order',
        'shortage_qty',
    ];

    protected $casts = [
        'qty' => 'float',
        'alt_qty' => 'float',
        'weight_gram' => 'float',
        'purity' => 'integer',
        'metal_price_per_gram' => 'float',
        'making_charge' => 'float',
        'stone_value' => 'float',
        'unit_price' => 'float',
        'subtotal' => 'float',
        'available_qty_at_order' => 'float',
        'shortage_qty' => 'float',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function metalValue(): float
    {
        if ($this->purity <= 0 || $this->weight_gram <= 0 || $this->metal_price_per_gram <= 0) {
            return 0;
        }

        return round($this->weight_gram * ($this->purity / 1000) * $this->metal_price_per_gram, 2);
    }
}

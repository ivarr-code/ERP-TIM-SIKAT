<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockBalance extends Model
{
    protected $fillable = [
        'material_id',
        'batch_id',
        'location_id',
        'qty_available',
        'qty_reserved',
        'qty_in_transit',
        'alt_qty_available',
        'alt_qty_in_transit',
    ];

    protected $casts = [
        'qty_available' => 'float',
        'qty_reserved' => 'float',
        'qty_in_transit' => 'float',
        'alt_qty_available' => 'float',
        'alt_qty_in_transit' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}

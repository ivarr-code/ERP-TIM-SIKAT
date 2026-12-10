<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoItem extends Model
{
    protected $fillable = [
        'sto_id',
        'material_id',
        'batch_id',
        'qty_requested',
        'qty_shipped',
        'qty_received',
        'alt_qty_requested',
        'alt_qty_shipped',
        'alt_qty_received',
    ];

    protected $casts = [
        'qty_requested' => 'float',
        'qty_shipped' => 'float',
        'qty_received' => 'float',
        'alt_qty_requested' => 'float',
        'alt_qty_shipped' => 'float',
        'alt_qty_received' => 'float',
    ];

    public function stockTransportOrder(): BelongsTo
    {
        return $this->belongsTo(StockTransportOrder::class, 'sto_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }
}

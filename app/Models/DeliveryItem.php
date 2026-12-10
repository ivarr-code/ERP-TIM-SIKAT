<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryItem extends Model
{
    protected $fillable = [
        'delivery_id',
        'so_item_id',
        'sto_item_id',
        'material_id',
        'batch_id',
        'qty_required',
        'qty_picked',
        'alt_qty_required',
        'alt_qty_picked',
        'scanned_barcode',
    ];

    protected $casts = [
        'qty_required' => 'float',
        'qty_picked' => 'float',
        'alt_qty_required' => 'float',
        'alt_qty_picked' => 'float',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(OutboundDelivery::class, 'delivery_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function soItem(): BelongsTo
    {
        return $this->belongsTo(SoItem::class, 'so_item_id');
    }

    public function stoItem(): BelongsTo
    {
        return $this->belongsTo(StoItem::class, 'sto_item_id');
    }
}

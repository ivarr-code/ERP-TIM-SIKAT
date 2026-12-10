<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoItem extends Model
{
    protected $fillable = [
        'po_id',
        'material_id',
        'qty_ordered',
        'qty_received',
        'alt_qty_ordered',
        'alt_qty_received',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'qty_ordered' => 'float',
        'qty_received' => 'float',
        'alt_qty_ordered' => 'float',
        'alt_qty_received' => 'float',
        'unit_price' => 'float',
        'subtotal' => 'float',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function qtyRemaining(): float
    {
        return max(0, round($this->qty_ordered - $this->qty_received, 3));
    }
}

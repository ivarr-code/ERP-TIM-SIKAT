<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrItem extends Model
{
    protected $fillable = [
        'pr_id',
        'material_id',
        'qty_requested',
        'alt_qty_requested',
        'estimated_price',
        'required_date',
        'notes',
    ];

    protected $casts = [
        'qty_requested' => 'float',
        'alt_qty_requested' => 'float',
        'estimated_price' => 'float',
        'required_date' => 'date',
    ];

    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}

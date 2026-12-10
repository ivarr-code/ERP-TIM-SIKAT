<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrItem extends Model
{
    protected $fillable = [
        'gr_id',
        'po_item_id',
        'sto_item_id',
        'material_id',
        'batch_id',
        'qty_received',
        'alt_qty_received',
        'actual_weight_gram',
        'spk_number',
        'qc_status',
    ];

    protected $casts = [
        'qty_received' => 'float',
        'alt_qty_received' => 'float',
        'actual_weight_gram' => 'float',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'gr_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function poItem(): BelongsTo
    {
        return $this->belongsTo(PoItem::class, 'po_item_id');
    }

    public function stoItem(): BelongsTo
    {
        return $this->belongsTo(StoItem::class, 'sto_item_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialBatch extends Model
{
    protected $fillable = [
        'material_id',
        'serial_number',
        'barcode',
        'spk_number',
        'po_id',
        'supplier_id',
        'actual_weight_gram',
        'actual_carat',
        'purity',
        'received_at',
        'status',
    ];

    protected $casts = [
        'actual_weight_gram' => 'float',
        'actual_carat' => 'float',
        'purity' => 'integer',
        'received_at' => 'datetime',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class, 'batch_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }
}

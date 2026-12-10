<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalInventoryItem extends Model
{
    protected $fillable = [
        'physical_inventory_id',
        'material_id',
        'batch_id',
        'system_qty',
        'counted_qty',
        'difference_qty',
        'variance_pct',
        'system_alt_qty',
        'counted_alt_qty',
        'notes',
    ];

    protected $casts = [
        'system_qty' => 'float',
        'counted_qty' => 'float',
        'difference_qty' => 'float',
        'variance_pct' => 'float',
        'system_alt_qty' => 'float',
        'counted_alt_qty' => 'float',
    ];

    public function physicalInventory(): BelongsTo
    {
        return $this->belongsTo(PhysicalInventory::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function recalculateVariance(): void
    {
        $this->difference_qty = round($this->counted_qty - $this->system_qty, 3);
        if ($this->system_qty > 0) {
            $this->variance_pct = round(($this->difference_qty / $this->system_qty) * 100, 2);
        } else {
            $this->variance_pct = $this->counted_qty > 0 ? 100.00 : 0.00;
        }
    }
}

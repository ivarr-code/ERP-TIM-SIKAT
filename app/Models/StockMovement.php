<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'movement_number',
        'movement_type',
        'reference_type',
        'reference_id',
        'material_id',
        'batch_id',
        'from_location_id',
        'to_location_id',
        'qty_base',
        'qty_alt',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'qty_base' => 'float',
        'qty_alt' => 'float',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaterialBatch::class, 'batch_id');
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sapMovementCode(): string
    {
        return match ($this->movement_type) {
            'GR_PO' => '101 - GR from PO',
            'GR_STO' => '101 - GR from STO',
            'GI_SO' => '601 - GI for Sales Order',
            'GI_STO' => '641 - GI to Stock In-Transit',
            'GI_RETURN' => '122 - Return to Supplier',
            'TRANSFER' => '311 - Transfer Posting',
            'OPNAME_ADJ' => '701/702 - Inventory Adj.',
            default => $this->movement_type,
        };
    }
}

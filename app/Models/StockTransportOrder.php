<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransportOrder extends Model
{
    protected $fillable = [
        'sto_number',
        'from_location_id',
        'to_location_id',
        'order_date',
        'expected_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'expected_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StoItem::class, 'sto_id');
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

    public function outboundDeliveries(): HasMany
    {
        return $this->hasMany(OutboundDelivery::class, 'reference_id')->where('delivery_type', 'STO');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'reference_id')->where('gr_type', 'STO');
    }
}

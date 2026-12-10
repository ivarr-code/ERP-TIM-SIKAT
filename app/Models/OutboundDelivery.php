<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OutboundDelivery extends Model
{
    protected $fillable = [
        'delivery_number',
        'delivery_type',
        'reference_id',
        'from_location_id',
        'to_location_id',
        'delivery_date',
        'picking_status',
        'pgi_status',
        'pgi_at',
        'notes',
        'created_by',
        'pgi_by',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'pgi_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryItem::class, 'delivery_id');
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

    public function pgiUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pgi_by');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'reference_id');
    }

    public function stockTransportOrder(): BelongsTo
    {
        return $this->belongsTo(StockTransportOrder::class, 'reference_id');
    }

    public function billingInvoice(): HasOne
    {
        return $this->hasOne(BillingInvoice::class, 'delivery_id');
    }

    public function isFullyPicked(): bool
    {
        if ($this->items->isEmpty()) {
            return false;
        }

        return $this->items->every(fn ($item) => $item->qty_picked >= $item->qty_required && $item->batch_id !== null);
    }
}

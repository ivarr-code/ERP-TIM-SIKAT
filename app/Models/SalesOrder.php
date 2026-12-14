<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    protected $fillable = [
        'so_number',
        'customer_id',
        'sales_location_id',
        'channel',
        'order_date',
        'availability_status',
        'status',
        'pp_status',
        'pp_promise_date',
        'pp_spk_number',
        'total_amount',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'pp_promise_date' => 'date',
        'total_amount' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SoItem::class, 'so_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'sales_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function outboundDeliveries(): HasMany
    {
        return $this->hasMany(OutboundDelivery::class, 'reference_id')->where('delivery_type', 'SO');
    }

    public function billingInvoice(): HasOne
    {
        return $this->hasOne(BillingInvoice::class, 'so_id');
    }

    public function triggeredRequisitions(): HasMany
    {
        return $this->hasMany(PurchaseRequisition::class, 'source_so_id');
    }

    public function hasShortage(): bool
    {
        return $this->items->sum('shortage_qty') > 0;
    }
}

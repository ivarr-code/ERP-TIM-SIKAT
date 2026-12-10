<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'phone',
        'email',
        'address',
        'branch_location_id',
        'payment_term_days',
    ];

    public function branchLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'branch_location_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function billingInvoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function paymentTermLabel(): string
    {
        return $this->payment_term_days > 0 ? 'NET '.$this->payment_term_days : 'TUNAI / COD';
    }
}

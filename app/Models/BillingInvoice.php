<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingInvoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'so_id',
        'delivery_id',
        'customer_id',
        'invoice_date',
        'due_date',
        'total_amount',
        'paid_amount',
        'ar_status',
        'fi_ar_posted',
        'paid_at',
        'payment_method',
        'payment_notes',
        'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'fi_ar_posted' => 'boolean',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(OutboundDelivery::class, 'delivery_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function outstandingAmount(): float
    {
        return max(0, round($this->total_amount - $this->paid_amount, 2));
    }

    public function isOverdue(): bool
    {
        return $this->ar_status !== 'PAID' && $this->due_date && $this->due_date->lt(now()->startOfDay());
    }
}

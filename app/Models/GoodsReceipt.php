<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    protected $fillable = [
        'gr_number',
        'gr_type',
        'reference_id',
        'location_id',
        'delivery_note_ref',
        'qc_status',
        'fi_status',
        'notes',
        'received_by',
        'received_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(GrItem::class, 'gr_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'reference_id');
    }

    public function stockTransportOrder(): BelongsTo
    {
        return $this->belongsTo(StockTransportOrder::class, 'reference_id');
    }

    public function supplierInvoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'gr_id');
    }

    public function passedQtyTotal(): float
    {
        return $this->items->where('qc_status', 'PASSED')->sum('qty_received');
    }
}

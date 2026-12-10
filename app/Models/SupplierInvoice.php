<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierInvoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'supplier_invoice_no',
        'po_id',
        'gr_id',
        'supplier_id',
        'invoice_date',
        'invoiced_qty',
        'invoiced_amount',
        'po_qty',
        'po_amount',
        'gr_qty',
        'gr_amount',
        'three_way_match_status',
        'mismatch_reason',
        'fi_ap_status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'verified_at' => 'datetime',
        'invoiced_qty' => 'float',
        'invoiced_amount' => 'float',
        'po_qty' => 'float',
        'po_amount' => 'float',
        'gr_qty' => 'float',
        'gr_amount' => 'float',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'gr_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

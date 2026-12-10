<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentFlow extends Model
{
    protected $fillable = [
        'root_type',
        'root_id',
        'step_order',
        'doc_type',
        'doc_number',
        'doc_id',
        'status',
        'notes',
    ];

    public function docTypeLabel(): string
    {
        return match ($this->doc_type) {
            'PR' => 'Purchase Requisition (ME51N)',
            'PO' => 'Purchase Order (ME21N)',
            'GR' => 'Goods Receipt (MIGO)',
            'MIRO' => 'Invoice Verification (MIRO)',
            'STO' => 'Stock Transport Order (STO)',
            'SO' => 'Sales Order (VA01)',
            'DELIVERY' => 'Outbound Delivery (VL01N)',
            'PGI' => 'Post Goods Issue (PGI)',
            'BILLING' => 'Billing Invoice (VF01)',
            'PAYMENT' => 'AR Payment / Pelunasan',
            'OPNAME' => 'Physical Inventory (MI01)',
            default => $this->doc_type,
        };
    }

    public function moduleBadge(): string
    {
        return match ($this->doc_type) {
            'PR', 'PO', 'GR', 'MIRO', 'STO', 'OPNAME' => 'MM',
            'SO', 'DELIVERY', 'PGI', 'BILLING' => 'SD',
            'PAYMENT' => 'FI-AR',
            default => 'ERP',
        };
    }

    public function url(): ?string
    {
        return match ($this->doc_type) {
            'PR' => route('mm.pr.show', $this->doc_id),
            'PO' => route('mm.po.show', $this->doc_id),
            'GR' => route('mm.migo.show', $this->doc_id),
            'MIRO' => route('mm.miro.index', ['highlight' => $this->doc_id]),
            'STO' => route('mm.sto.show', $this->doc_id),
            'SO' => route('sd.so.show', $this->doc_id),
            'DELIVERY', 'PGI' => route('sd.delivery.show', $this->doc_id),
            'BILLING', 'PAYMENT' => route('sd.billing.show', $this->doc_id),
            'OPNAME' => route('mm.opname.show', $this->doc_id),
            default => null,
        };
    }
}

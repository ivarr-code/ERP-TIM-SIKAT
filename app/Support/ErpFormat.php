<?php

namespace App\Support;

class ErpFormat
{
    public static function rupiah(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $val = (float) ($amount ?? 0);
        $formatted = number_format($val, 0, ',', '.');

        return $withSymbol ? 'Rp '.$formatted : $formatted;
    }

    public static function qty(float|int|string|null $qty, int $maxDecimals = 3): string
    {
        $val = (float) ($qty ?? 0);
        if (abs($val - round($val)) < 0.0001) {
            return number_format($val, 0, ',', '.');
        }
        $str = number_format($val, $maxDecimals, ',', '.');

        return rtrim(rtrim($str, '0'), ',');
    }

    public static function badgeClass(string $status): string
    {
        return match (strtoupper($status)) {
            'RELEASED', 'PASSED', 'MATCHED', 'RECEIVED', 'POSTED', 'POSTED_INVENTORY', 'POSTED_AP', 'POSTED_AR', 'PAID', 'AVAILABLE', 'ACTIVE', 'PICKED', 'CLOSED' => 'bg-emerald-50 text-[#107e3e] border border-emerald-200',
            'OPEN', 'COUNTING', 'CONVERTED_TO_PO', 'DELIVERED', 'BILLED', 'PARTIAL_RECEIVED', 'PARTIAL' => 'bg-blue-50 text-[#0a6ed1] border border-blue-200',
            'PENDING', 'PENDING_APPROVAL', 'DELIVERED_IN_TRANSIT', 'IN_TRANSIT', 'DRAFT', 'SHORTAGE_PR_TRIGGERED', 'SO_SHORTAGE', 'LOW_STOCK', 'PP_MRP', 'UNPAID' => 'bg-amber-50 text-[#b45309] border border-amber-200',
            'REJECTED', 'MISMATCH', 'OVERDUE', 'RETURNED', 'CANCELLED', 'DEPLETED' => 'bg-red-50 text-[#bb0000] border border-red-200',
            'SOLD' => 'bg-slate-100 text-slate-700 border border-slate-300',
            default => 'bg-slate-100 text-slate-600 border border-slate-200',
        };
    }

    public static function statusLabel(string $status): string
    {
        return match (strtoupper($status)) {
            'DRAFT' => 'Draft',
            'PENDING_APPROVAL' => 'Menunggu Approval',
            'RELEASED' => 'Released / Disetujui',
            'REJECTED' => 'Ditolak',
            'CONVERTED_TO_PO' => 'Converted to PO',
            'OPEN' => 'Open',
            'PARTIAL_RECEIVED' => 'Diterima Sebagian',
            'RECEIVED' => 'Received',
            'CLOSED' => 'Closed',
            'CANCELLED' => 'Dibatalkan',
            'OVERDUE' => 'OVERDUE / Terlambat',
            'PASSED' => 'QC Passed',
            'RETURNED' => 'Retur Supplier',
            'POSTED_INVENTORY' => 'FI: Posted Inventory',
            'POSTED_AP' => 'FI: Posted AP',
            'POSTED_AR' => 'FI: Posted AR',
            'MATCHED' => '3-Way Matched',
            'MISMATCH' => 'Mismatch / Selisih',
            'DELIVERED_IN_TRANSIT' => 'In-Transit (Dikirim)',
            'COUNTING' => 'Sedang Dihitung',
            'POSTED' => 'Posted',
            'AVAILABLE' => 'ATP: Tersedia',
            'SHORTAGE_PR_TRIGGERED' => 'Shortage → PR Auto',
            'DELIVERED' => 'PGI / Terkirim',
            'BILLED' => 'Billed (Invoiced)',
            'UNPAID' => 'AR: Unpaid',
            'PARTIAL' => 'AR: Partial',
            'PAID' => 'AR: Lunas (Paid)',
            'PENDING' => 'Pending',
            'PICKED' => 'Picked',
            'SO_SHORTAGE' => 'Auto: SO Shortage',
            'LOW_STOCK' => 'Auto: Low Stock',
            'PP_MRP' => 'Auto: PP MRP',
            'GI_PP' => 'GI Produksi (PP)',
            'GR_PP_FG' => 'GR Barang Jadi (PP)',
            'MANUAL' => 'Manual',
            default => $status,
        };
    }
}

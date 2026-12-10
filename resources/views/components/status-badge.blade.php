@props(['status', 'label' => null])

@php
    $upper = strtoupper((string) $status);
    $classes = match ($upper) {
        'RELEASED', 'PASSED', 'MATCHED', 'RECEIVED', 'POSTED', 'POSTED_INVENTORY', 'PAID', 'AVAILABLE', 'ACTIVE', 'PICKED', 'CLOSED'
            => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
        'POSTED_AP', 'POSTED_AR'
            => 'bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20',
        'OPEN', 'COUNTING', 'CONVERTED_TO_PO', 'DELIVERED', 'BILLED', 'PARTIAL_RECEIVED', 'PARTIAL', 'STORE', 'BRANCH', 'EVENT', 'MANUAL'
            => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20',
        'PENDING', 'PENDING_APPROVAL', 'DELIVERED_IN_TRANSIT', 'IN_TRANSIT', 'DRAFT', 'SHORTAGE_PR_TRIGGERED', 'SO_SHORTAGE', 'LOW_STOCK', 'UNPAID'
            => 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/25',
        'REJECTED', 'MISMATCH', 'OVERDUE', 'RETURNED', 'CANCELLED', 'DEPLETED', 'NO_POSTING_RETURNED'
            => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
        default
            => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/20',
    };
    $text = $label ?? match ($upper) {
        'DRAFT' => 'Draft',
        'PENDING_APPROVAL' => 'Perlu Persetujuan',
        'RELEASED' => 'Disetujui',
        'REJECTED' => 'Ditolak',
        'CONVERTED_TO_PO' => 'Jadi PO',
        'OPEN' => 'Terbuka',
        'PARTIAL_RECEIVED' => 'Diterima Sebagian',
        'RECEIVED' => 'Diterima',
        'CLOSED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan',
        'OVERDUE' => 'Terlambat',
        'PASSED' => 'Lolos QC',
        'RETURNED' => 'Retur',
        'POSTED_INVENTORY' => 'FI: Stok Posted',
        'POSTED_AP' => 'FI: AP Posted',
        'POSTED_AR' => 'FI: AR Posted',
        'MATCHED' => 'Cocok (3-Way)',
        'MISMATCH' => 'Selisih',
        'DELIVERED_IN_TRANSIT' => 'Dalam Perjalanan',
        'COUNTING' => 'Dihitung',
        'POSTED' => 'Posted',
        'AVAILABLE' => 'Stok Tersedia',
        'SHORTAGE_PR_TRIGGERED' => 'Stok Kurang',
        'DELIVERED' => 'Terkirim (PGI)',
        'BILLED' => 'Tertagih',
        'UNPAID' => 'Belum Lunas',
        'PARTIAL' => 'Bayar Sebagian',
        'PAID' => 'Lunas',
        'PENDING' => 'Menunggu',
        'PICKED' => 'Siap Kirim',
        'SO_SHORTAGE' => 'Shortage SO',
        'LOW_STOCK' => 'Stok Min.',
        'MANUAL' => 'Manual',
        'NO_POSTING_RETURNED' => 'Retur QC',
        default => $status,
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap {$classes}"]) }}>
    {{ $text }}
</span>

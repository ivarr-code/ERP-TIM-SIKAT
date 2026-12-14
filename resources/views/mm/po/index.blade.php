@extends('layouts.erp')

@section('title', 'Pesanan Pembelian (PO)')

@section('breadcrumb')
    <span>Pengadaan</span><span>/</span><span>Pesanan (PO)</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Pesanan Pembelian</h1>
            <x-module-pill module="MM" />
        </div>
        <a href="{{ route('mm.po.create') }}" class="erp-btn-mm">+ Buat PO Baru</a>
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        {{-- Released PRs compact strip --}}
        @if($releasedPrs->isNotEmpty())
            <div class="px-4 py-3 rounded-xl bg-sky-50 border border-sky-200 flex flex-wrap items-center gap-2 text-xs text-sky-900">
                <span class="font-semibold">PR siap dijadikan PO:</span>
                @foreach($releasedPrs as $rpr)
                    <a href="{{ route('mm.po.create', ['pr_id' => $rpr->id]) }}"
                       class="font-mono font-semibold px-2.5 py-1 rounded-lg bg-white border border-sky-200 text-[#0a6ed1] hover:bg-[#0a6ed1] hover:text-white transition">
                        {{ $rpr->pr_number }} →
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Filter Tabs --}}
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['all' => 'Semua', 'open' => 'Aktif', 'overdue' => 'Terlambat', 'received' => 'Selesai'] as $key => $lbl)
                <a href="{{ route('mm.po.index', ['filter' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $filter === $key ? ($key === 'overdue' ? 'bg-rose-600 text-white' : 'bg-slate-900 text-white') : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    {{ $lbl }} <span class="ml-1 opacity-75">{{ $stats[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        {{-- Clean 6-Column PO Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. PO</th>
                            <th class="text-left">Jatuh Tempo</th>
                            <th class="text-left">Pemasok</th>
                            <th class="text-right">Total</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $po)
                            @php $overdue = $po->isOverdue(); @endphp
                            <tr class="{{ $overdue ? 'bg-rose-50/35' : '' }}">
                                <td>
                                    <a href="{{ route('mm.po.show', $po) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $po->po_number }}</a>
                                    <div class="text-xs text-slate-400">{{ $po->items->count() }} item · {{ $po->destinationLocation->code }}</div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="text-xs {{ $overdue ? 'text-rose-600 font-semibold' : 'text-slate-600' }}">{{ $po->due_date->format('d M Y') }}</div>
                                    @if($overdue)
                                        <span class="text-[11px] font-medium text-rose-600">Telat {{ $po->daysOverdue() }} hari</span>
                                    @endif
                                </td>
                                <td class="text-xs font-medium text-slate-800">{{ $po->supplier->name }}</td>
                                <td class="text-right font-mono text-xs font-semibold text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($po->total_amount) }}</td>
                                <td>
                                    <x-status-badge :status="$overdue ? 'OVERDUE' : $po->status" />
                                </td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    @if(in_array($po->status, ['OPEN', 'PARTIAL_RECEIVED']))
                                        <a href="{{ route('mm.migo.index', ['tab' => 'gr_po', 'po_id' => $po->id]) }}"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Terima</a>
                                    @endif
                                    <a href="{{ route('mm.po.show', $po) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                                    <a href="{{ route('pdf.po', $po) }}" target="_blank" class="text-xs text-slate-400 hover:text-slate-700">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Tidak ada pesanan pembelian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection

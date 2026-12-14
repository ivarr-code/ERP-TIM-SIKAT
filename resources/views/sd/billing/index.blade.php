@extends('layouts.erp')

@section('title', 'Invoice & Piutang')

@section('breadcrumb')
    <span>Penjualan</span><span>/</span><span>Invoice &amp; Piutang</span>
@endsection

@section('page-header')
    <div class="flex items-center gap-2.5">
        <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Invoice &amp; Piutang (AR)</h1>
        <x-module-pill module="SD" />
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- 3 Color-Accented KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="erp-card border-t-4 border-t-blue-500 p-5">
                <div class="text-xs font-semibold text-slate-500">Total Ditagihkan</div>
                <div class="mt-2 font-display font-mono text-xl font-bold text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['total_invoiced']) }}</div>
            </div>
            <div class="erp-card border-t-4 border-t-emerald-500 p-5">
                <div class="text-xs font-semibold text-slate-500">Sudah Lunas</div>
                <div class="mt-2 font-display font-mono text-xl font-bold text-emerald-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['total_paid']) }}</div>
            </div>
            <div class="erp-card border-t-4 border-t-teal-500 p-5">
                <div class="text-xs font-semibold text-slate-500">Piutang Belum Lunas (AR)</div>
                <div class="mt-2 font-display font-mono text-xl font-bold text-teal-700 tabular-nums">{{ \App\Support\ErpFormat::rupiah($kpis['total_outstanding']) }}</div>
            </div>
        </div>

        {{-- Ready to Bill Strip --}}
        @if($readyDeliveries->isNotEmpty())
            <div class="erp-card p-5 space-y-3 border-emerald-200 bg-emerald-50/40">
                <div class="text-xs font-semibold text-emerald-800">Siap Dibuatkan Invoice ({{ $readyDeliveries->count() }})</div>
                <div class="space-y-2">
                    @foreach($readyDeliveries as $rd)
                        @php $rso = $readySoMap[$rd->reference_id] ?? null; @endphp
                        <div class="px-4 py-3 rounded-xl bg-white border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="font-mono font-semibold text-slate-900">{{ $rd->delivery_number }}</span>
                                @if($rso)
                                    <span class="text-slate-500 ml-1">· {{ $rso->customer->name }} · <strong class="font-mono text-slate-900">{{ \App\Support\ErpFormat::rupiah($rso->total_amount) }}</strong></span>
                                @endif
                            </div>
                            <form action="{{ route('sd.billing.from-delivery', $rd) }}" method="POST">
                                @csrf
                                <button type="submit" class="erp-btn-primary !py-1.5 !px-3 text-xs">+ Buat Invoice</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Clean 6-Column Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Invoice</th>
                            <th class="text-left">Jatuh Tempo</th>
                            <th class="text-left">Pelanggan</th>
                            <th class="text-right">Total / Sisa</th>
                            <th class="text-left">Status AR</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                            <tr>
                                <td>
                                    <a href="{{ route('sd.billing.show', $inv) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $inv->invoice_number }}</a>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $inv->salesOrder->so_number }}</div>
                                </td>
                                <td class="text-xs whitespace-nowrap {{ $inv->isOverdue() ? 'text-rose-600 font-semibold' : 'text-slate-600' }}">
                                    {{ $inv->due_date->format('d M Y') }}
                                </td>
                                <td class="text-xs font-medium text-slate-900">{{ $inv->customer->name }}</td>
                                <td class="text-right font-mono text-xs tabular-nums">
                                    <div class="font-semibold text-slate-900">{{ \App\Support\ErpFormat::rupiah($inv->total_amount) }}</div>
                                    @if($inv->outstandingAmount() > 0)
                                        <div class="text-amber-700 text-[11px]">Sisa {{ \App\Support\ErpFormat::rupiah($inv->outstandingAmount()) }}</div>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$inv->ar_status" /></td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('sd.billing.show', $inv) }}"
                                       class="{{ $inv->ar_status !== 'PAID' ? 'px-2.5 py-1 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold' : 'text-slate-600 hover:text-blue-600 font-medium' }} text-xs">
                                        {{ $inv->ar_status !== 'PAID' ? 'Catat Bayar' : 'Detail' }}
                                    </a>
                                    <a href="{{ route('pdf.invoice', $inv) }}" target="_blank" class="text-xs text-slate-400 hover:text-slate-700">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada billing invoice.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
@endsection

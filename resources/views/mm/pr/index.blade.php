@extends('layouts.erp')

@section('title', 'Permintaan Pembelian')

@section('breadcrumb')
    <span>Pengadaan</span><span>/</span><span>Permintaan (PR)</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Permintaan Pembelian</h1>
            <x-module-pill module="MM" />
        </div>
        <a href="{{ route('mm.pr.create') }}" class="erp-btn-amber">+ Buat PR Baru</a>
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        {{-- Compact Filter Tabs --}}
        @php
            $active = request('status', 'ALL');
            $tabs = [
                'ALL' => 'Semua',
                'PENDING_APPROVAL' => 'Perlu Persetujuan',
                'RELEASED' => 'Disetujui',
                'CONVERTED_TO_PO' => 'Jadi PO',
                'REJECTED' => 'Ditolak',
            ];
        @endphp
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach($tabs as $key => $label)
                <a href="{{ route('mm.pr.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $active === $key ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }} <span class="ml-1 opacity-70">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        {{-- Clean 6-Column Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Dokumen</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Lokasi &amp; Sumber</th>
                            <th class="text-right">Estimasi Total</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requisitions as $pr)
                            <tr>
                                <td>
                                    <a href="{{ route('mm.pr.show', $pr) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $pr->pr_number }}</a>
                                    <div class="text-xs text-slate-500">{{ $pr->items->count() }} item</div>
                                </td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $pr->created_at->format('d M Y') }}</td>
                                <td class="text-xs">
                                    <div class="font-medium text-slate-800">{{ $pr->requestLocation->name }}</div>
                                    <div class="text-slate-400">
                                        {{ \App\Support\ErpFormat::statusLabel($pr->source_type) }}
                                        @if($pr->sourceSalesOrder) · {{ $pr->sourceSalesOrder->so_number }} @endif
                                    </div>
                                </td>
                                <td class="text-right font-mono text-xs font-semibold text-slate-800 tabular-nums">
                                    {{ \App\Support\ErpFormat::rupiah($pr->totalEstimatedAmount()) }}
                                </td>
                                <td><x-status-badge :status="$pr->status" /></td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    @if($pr->status === 'PENDING_APPROVAL')
                                        <form action="{{ route('mm.pr.approve', $pr) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold">Setujui</button>
                                        </form>
                                    @elseif($pr->status === 'RELEASED')
                                        <a href="{{ route('mm.po.create', ['pr_id' => $pr->id]) }}" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Buat PO</a>
                                    @endif
                                    <a href="{{ route('mm.pr.show', $pr) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada permintaan pembelian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requisitions->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $requisitions->links() }}</div>
            @endif
        </div>
    </div>
@endsection

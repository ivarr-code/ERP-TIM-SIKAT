@extends('layouts.erp')

@section('title', $pr->pr_number)

@section('breadcrumb')
    <a href="{{ route('mm.pr.index') }}">Permintaan (PR)</a>
    <span>/</span>
    <span class="font-mono">{{ $pr->pr_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $pr->pr_number }}</h1>
            <x-module-pill module="MM" />
            <x-status-badge :status="$pr->status" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($pr->status === 'DRAFT')
                <form action="{{ route('mm.pr.submit', $pr) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-amber">Ajukan Persetujuan →</button>
                </form>
            @elseif($pr->status === 'PENDING_APPROVAL')
                <form action="{{ route('mm.pr.approve', $pr) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-amber">Setujui PR →</button>
                </form>
            @elseif($pr->status === 'RELEASED')
                <a href="{{ route('mm.po.create', ['pr_id' => $pr->id]) }}" class="erp-btn-mm">Buat PO dari PR ini →</a>
            @elseif($pr->purchaseOrder)
                <a href="{{ route('mm.po.show', $pr->purchaseOrder) }}" class="erp-btn-mm">Buka {{ $pr->purchaseOrder->po_number }} →</a>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $po = $pr->purchaseOrder;
        $steps = [
            ['label' => 'Permintaan (PR)', 'meta' => $pr->pr_number, 'state' => $pr->status === 'REJECTED' ? 'error' : (in_array($pr->status, ['RELEASED', 'CONVERTED_TO_PO']) ? 'done' : 'current')],
            ['label' => 'Pesanan (PO)', 'meta' => $po?->po_number, 'state' => $po ? (in_array($po->status, ['RECEIVED', 'CLOSED']) ? 'done' : 'current') : ($pr->status === 'RELEASED' ? 'current' : 'pending')],
            ['label' => 'Terima Barang (GR)', 'meta' => null, 'state' => ($po && in_array($po->status, ['RECEIVED', 'CLOSED'])) ? 'done' : 'pending'],
            ['label' => 'Verifikasi Tagihan', 'meta' => null, 'state' => ($po && $po->status === 'CLOSED') ? 'done' : 'pending'],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                {{-- Metadata --}}
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><span class="text-slate-400 block">Lokasi</span><strong class="text-slate-900 mt-0.5 block">{{ $pr->requestLocation->name }}</strong></div>
                    <div><span class="text-slate-400 block">Sumber</span><strong class="text-slate-900 mt-0.5 block">{{ \App\Support\ErpFormat::statusLabel($pr->source_type) }}</strong>
                        @if($pr->sourceSalesOrder)
                            <a href="{{ route('sd.so.show', $pr->sourceSalesOrder) }}" class="font-mono text-[#0a6ed1] hover:underline">{{ $pr->sourceSalesOrder->so_number }}</a>
                        @endif
                    </div>
                    <div><span class="text-slate-400 block">Pemohon</span><strong class="text-slate-900 mt-0.5 block">{{ $pr->requester?->name ?? '-' }}</strong></div>
                    <div><span class="text-slate-400 block">Disetujui Oleh</span><strong class="text-slate-900 mt-0.5 block">{{ $pr->approver?->name ?? '-' }}</strong></div>
                    @if($pr->notes)
                        <div class="col-span-2 sm:col-span-4 pt-3 border-t border-slate-100 text-slate-600">{{ $pr->notes }}</div>
                    @endif
                    @if($pr->rejection_reason)
                        <div class="col-span-2 sm:col-span-4 p-3 rounded-lg bg-rose-50 text-rose-700">Ditolak: {{ $pr->rejection_reason }}</div>
                    @endif
                </div>

                {{-- Items --}}
                <div class="erp-card overflow-hidden">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Est. Harga</th>
                                <th class="text-left">Tgl Butuh</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pr->items as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('mm.materials.show', $item->material) }}" class="font-medium text-slate-900 hover:text-[#0a6ed1]">{{ $item->material->name }}</a>
                                        <div class="font-mono text-xs text-slate-400">{{ $item->material->code }}</div>
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums">
                                        {{ \App\Support\ErpFormat::qty($item->qty_requested) }} {{ $item->material->base_uom }}
                                        @if($item->alt_qty_requested)
                                            <div class="text-slate-400">{{ \App\Support\ErpFormat::qty($item->alt_qty_requested, 2) }} {{ $item->material->alt_uom }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono text-xs tabular-nums">{{ \App\Support\ErpFormat::rupiah($item->estimated_price) }}</td>
                                    <td class="text-xs text-slate-600">{{ $item->required_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($item->qty_requested * $item->estimated_price) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end text-sm font-semibold text-slate-900">
                        Total: <span class="font-mono ml-2">{{ \App\Support\ErpFormat::rupiah($pr->totalEstimatedAmount()) }}</span>
                    </div>
                </div>

                @if($pr->status === 'PENDING_APPROVAL')
                    <div class="erp-card p-5">
                        <form action="{{ route('mm.pr.reject', $pr) }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                            @csrf
                            <input type="text" name="rejection_reason" required placeholder="Alasan penolakan jika ditolak..." class="erp-input flex-1">
                            <button type="submit" class="erp-btn-danger">Tolak PR</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

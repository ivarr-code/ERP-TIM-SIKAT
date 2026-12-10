@extends('layouts.erp')

@section('title', $opname->doc_number)

@section('breadcrumb')
    <a href="{{ route('mm.opname.index') }}">Stock Opname</a>
    <span>/</span>
    <span class="font-mono">{{ $opname->doc_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $opname->doc_number }}</h1>
            <x-module-pill module="MM" />
            <x-status-badge :status="$opname->status" />
            <span class="text-xs text-slate-500">{{ $opname->location->name }}</span>
        </div>
        @if($opname->status === 'PENDING_APPROVAL')
            <form action="{{ route('mm.opname.approve', $opname) }}" method="POST">
                @csrf
                <button type="submit" class="erp-btn-amber">Setujui &amp; Sesuaikan Stok →</button>
            </form>
        @endif
    </div>
@endsection

@section('content')
    @php
        $steps = [
            ['label' => 'Hitung Fisik', 'meta' => $opname->count_date->format('d M Y'), 'state' => $opname->status === 'COUNTING' ? 'current' : 'done'],
            ['label' => 'Persetujuan Manager', 'meta' => $opname->approver?->name, 'state' => $opname->status === 'PENDING_APPROVAL' ? 'current' : ($opname->status === 'POSTED' ? 'done' : 'pending')],
            ['label' => 'Stok Disesuaikan', 'meta' => $opname->status === 'POSTED' ? 'Posted' : null, 'state' => $opname->status === 'POSTED' ? 'done' : 'pending'],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        {{-- Scan Bar --}}
        @if($opname->status === 'COUNTING')
            <div class="erp-card p-5" x-data="{ barcode: '' }">
                <form x-ref="scanForm" action="{{ route('mm.opname.scan', $opname) }}" method="POST" class="flex flex-wrap items-end gap-2.5">
                    @csrf
                    <div class="flex-1 min-w-[220px]">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Scan Barcode Fisik</label>
                        <input type="text" name="barcode" x-model="barcode" required autofocus
                               @keydown.enter.prevent="$refs.scanForm.submit()"
                               placeholder="Scan barcode atau pilih simulasi..."
                               class="erp-input font-mono">
                    </div>
                    <div class="w-24">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Qty</label>
                        <input type="number" step="0.001" min="0.001" name="increment_qty" value="1" class="erp-input font-mono text-right">
                    </div>
                    <button type="submit" class="erp-btn-mm">+ Tambah</button>
                    <button type="button"
                            @click="window.openBarcodeSimulator({ mode: 'available', locationId: {{ $opname->location_id }}, title: 'Simulasi Scan Opname', onSelect: (code) => { barcode = code; $nextTick(() => $refs.scanForm.submit()); } })"
                            class="erp-btn-secondary">Simulasi Scan</button>
                    <button type="button"
                            @click="window.openCameraScanner({ onScan: (code) => { barcode = code; $nextTick(() => $refs.scanForm.submit()); } })"
                            class="erp-btn-secondary">Kamera</button>
                </form>
            </div>
        @endif

        <form action="{{ route('mm.opname.save-counts', $opname) }}" method="POST">
            @csrf
            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div class="text-sm font-semibold text-slate-900 flex items-center gap-1.5">
                        Lembar Hitung
                        <x-help-tip text="Target varian ≤ 1%. Selisih di atas 1% ditandai merah." />
                    </div>
                    @if($opname->status === 'COUNTING')
                        <button type="submit" name="action" value="match_system" class="erp-btn-secondary !py-1.5 !px-3 text-xs">
                            Samakan Qty Sistem
                        </button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material &amp; Serial</th>
                                <th class="text-right">Sistem</th>
                                <th class="text-right w-32">Fisik</th>
                                <th class="text-right">Selisih</th>
                                <th class="text-right">Varian</th>
                                <th class="text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($opname->items as $item)
                                @php $isHighVar = abs($item->variance_pct) > 1.0; @endphp
                                <tr class="{{ $isHighVar ? 'bg-rose-50/40' : '' }}">
                                    <td>
                                        <div class="font-medium text-slate-900">{{ $item->material->name }}</div>
                                        <div class="font-mono text-xs text-slate-400">{{ $item->batch->serial_number }}</div>
                                    </td>
                                    <td class="text-right font-mono text-xs tabular-nums">
                                        {{ \App\Support\ErpFormat::qty($item->system_qty) }} {{ $item->material->base_uom }}
                                        @if($item->material->has_dual_uom && $item->system_alt_qty !== null)
                                            <div class="text-slate-400">{{ \App\Support\ErpFormat::qty($item->system_alt_qty, 2) }} ct</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($opname->status === 'COUNTING')
                                            <input type="number" step="0.001" min="0" name="items[{{ $item->id }}][counted_qty]"
                                                   value="{{ $item->counted_qty }}" class="erp-input font-mono text-right">
                                            @if($item->material->has_dual_uom)
                                                <input type="number" step="0.01" min="0" name="items[{{ $item->id }}][counted_alt_qty]"
                                                       value="{{ $item->counted_alt_qty }}" placeholder="karat" class="erp-input font-mono text-right mt-1 text-xs">
                                            @endif
                                        @else
                                            <div class="text-right font-mono text-xs font-semibold">{{ \App\Support\ErpFormat::qty($item->counted_qty) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums {{ $item->difference_qty == 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $item->difference_qty > 0 ? '+' : '' }}{{ \App\Support\ErpFormat::qty($item->difference_qty) }}
                                    </td>
                                    <td class="text-right">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-mono font-semibold {{ $isHighVar ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20' : 'bg-emerald-50 text-emerald-700' }}">
                                            {{ number_format($item->variance_pct, 2) }}%
                                        </span>
                                    </td>
                                    <td>
                                        @if($opname->status === 'COUNTING')
                                            <input type="text" name="items[{{ $item->id }}][notes]" value="{{ $item->notes }}" placeholder="Catatan" class="erp-input text-xs">
                                        @else
                                            <span class="text-xs text-slate-500">{{ $item->notes ?? '-' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($opname->status === 'COUNTING')
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="submit" name="action" value="save" class="erp-btn-secondary">Simpan Draft</button>
                        <button type="submit" name="action" value="submit" class="erp-btn-amber">Ajukan Persetujuan →</button>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection

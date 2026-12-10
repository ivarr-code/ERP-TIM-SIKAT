@extends('layouts.erp')

@section('title', $gr->gr_number)

@section('breadcrumb')
    <a href="{{ route('mm.migo.index') }}">Terima Barang</a>
    <span>/</span>
    <span class="font-mono">{{ $gr->gr_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $gr->gr_number }}</h1>
            <x-module-pill module="MM" />
            <x-status-badge :status="$gr->qc_status" />
            <x-status-badge :status="$gr->fi_status" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($gr->qc_status === 'PASSED')
                <a href="{{ route('pdf.barcode.gr', $gr) }}" target="_blank" class="erp-btn-pdf">Cetak Label PDF</a>
                @if($gr->gr_type === 'PO')
                    <a href="{{ route('mm.miro.index', ['gr_id' => $gr->id]) }}" class="erp-btn-amber">Verifikasi Tagihan →</a>
                @else
                    <a href="{{ route('sd.so.create') }}" class="erp-btn-sd">Buat Penjualan →</a>
                @endif
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $steps = $gr->gr_type === 'PO'
            ? [
                ['label' => 'Pesanan (PO)', 'meta' => $reference?->po_number, 'state' => 'done'],
                ['label' => 'Terima Barang (GR)', 'meta' => $gr->gr_number, 'state' => $gr->qc_status === 'PASSED' ? 'done' : 'error'],
                ['label' => 'Verifikasi Tagihan', 'meta' => null, 'state' => $gr->qc_status === 'PASSED' ? 'current' : 'pending'],
            ]
            : [
                ['label' => 'STO', 'meta' => $reference?->sto_number, 'state' => 'done'],
                ['label' => 'Pengiriman & PGI', 'meta' => null, 'state' => 'done'],
                ['label' => 'Diterima Cabang', 'meta' => $gr->gr_number, 'state' => 'done'],
            ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block">Referensi</span>
                        @if($gr->gr_type === 'PO' && $reference)
                            <a href="{{ route('mm.po.show', $reference) }}" class="font-mono font-semibold text-[#0a6ed1] hover:underline mt-0.5 block">{{ $reference->po_number }}</a>
                        @elseif($gr->gr_type === 'STO' && $reference)
                            <a href="{{ route('mm.sto.show', $reference) }}" class="font-mono font-semibold text-[#0a6ed1] hover:underline mt-0.5 block">{{ $reference->sto_number }}</a>
                        @endif
                    </div>
                    <div><span class="text-slate-400 block">Lokasi</span><strong class="text-slate-900 mt-0.5 block">{{ $gr->location->name }}</strong></div>
                    <div><span class="text-slate-400 block">Surat Jalan</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $gr->delivery_note_ref }}</strong></div>
                    <div><span class="text-slate-400 block">Waktu Terima</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $gr->received_at->format('d M Y, H:i') }}</strong></div>
                </div>

                <div class="erp-card divide-y divide-slate-100">
                    @foreach($gr->items as $item)
                        <div class="p-6 flex flex-wrap items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm text-slate-900">{{ $item->material->name }}</span>
                                    <x-status-badge :status="$item->qc_status" />
                                </div>
                                <div class="text-xs text-slate-500 font-mono">
                                    {{ \App\Support\ErpFormat::qty($item->qty_received) }} {{ $item->material->base_uom }}
                                    @if($item->alt_qty_received !== null) · {{ \App\Support\ErpFormat::qty($item->alt_qty_received, 2) }} {{ $item->material->alt_uom }} @endif
                                    @if($item->actual_weight_gram) · {{ \App\Support\ErpFormat::qty($item->actual_weight_gram, 3) }}g @endif
                                    @if($item->spk_number) · <span class="text-amber-700">{{ $item->spk_number }}</span> @endif
                                </div>
                            </div>
                            @if($item->batch)
                                <div class="flex items-center gap-4">
                                    <div class="p-2.5 rounded-lg border border-dashed border-slate-300 bg-white text-center">
                                        {!! $barcodes[$item->batch->id] ?? '' !!}
                                        <div class="font-mono text-[10px] font-semibold text-slate-700 mt-1">{{ $item->batch->serial_number }}</div>
                                    </div>
                                    <a href="{{ route('pdf.barcode.batch', $item->batch) }}" target="_blank" class="erp-btn-pdf text-xs">PDF</a>
                                </div>
                            @else
                                <span class="text-xs text-rose-600 font-medium">Diretur ke pemasok</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

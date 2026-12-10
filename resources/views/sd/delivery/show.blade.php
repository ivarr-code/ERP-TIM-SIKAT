@extends('layouts.erp')

@section('title', $delivery->delivery_number)

@section('breadcrumb')
    <a href="{{ route('sd.delivery.index') }}">Pengiriman &amp; PGI</a>
    <span>/</span>
    <span class="font-mono">{{ $delivery->delivery_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $delivery->delivery_number }}</h1>
            <x-module-pill module="SD" />
            <x-status-badge :status="$delivery->pgi_status" :label="$delivery->pgi_status === 'POSTED' ? 'PGI Posted' : 'Menunggu PGI'" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pdf.delivery', $delivery) }}" target="_blank" class="erp-btn-pdf">Surat Jalan PDF</a>
            @if($delivery->pgi_status === 'PENDING' && $delivery->isFullyPicked())
                <form action="{{ route('sd.delivery.pgi', $delivery) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-mm">Post Goods Issue (PGI) →</button>
                </form>
            @elseif($delivery->pgi_status === 'POSTED' && $delivery->delivery_type === 'SO' && ! $delivery->billingInvoice)
                <form action="{{ route('sd.billing.from-delivery', $delivery) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-sd">Terbitkan Billing Invoice →</button>
                </form>
            @elseif($delivery->billingInvoice)
                <a href="{{ route('sd.billing.show', $delivery->billingInvoice) }}" class="erp-btn-sd">Buka {{ $delivery->billingInvoice->invoice_number }} →</a>
            @elseif($delivery->pgi_status === 'POSTED' && $delivery->delivery_type === 'STO' && $reference && $reference->status === 'DELIVERED_IN_TRANSIT')
                <a href="{{ route('mm.migo.index', ['tab' => 'gr_sto', 'sto_id' => $reference->id]) }}" class="erp-btn-mm">
                    Terima di {{ $delivery->toLocation?->code }} →
                </a>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $steps = $delivery->delivery_type === 'SO'
            ? [
                ['label' => 'Sales Order', 'meta' => $reference?->so_number, 'state' => 'done'],
                ['label' => 'Picking Barcode', 'meta' => $delivery->picking_status, 'state' => $delivery->isFullyPicked() ? 'done' : 'current'],
                ['label' => 'Post Goods Issue', 'meta' => $delivery->pgi_at?->format('d M H:i'), 'state' => $delivery->pgi_status === 'POSTED' ? 'done' : ($delivery->isFullyPicked() ? 'current' : 'pending')],
                ['label' => 'Billing Invoice', 'meta' => $delivery->billingInvoice?->invoice_number, 'state' => $delivery->billingInvoice ? 'done' : ($delivery->pgi_status === 'POSTED' ? 'current' : 'pending')],
            ]
            : [
                ['label' => 'STO', 'meta' => $reference?->sto_number, 'state' => 'done'],
                ['label' => 'Picking & PGI', 'meta' => $delivery->delivery_number, 'state' => $delivery->pgi_status === 'POSTED' ? 'done' : 'current'],
                ['label' => 'Diterima Cabang', 'meta' => $delivery->toLocation?->code, 'state' => ($reference && $reference->status === 'RECEIVED') ? 'done' : ($delivery->pgi_status === 'POSTED' ? 'current' : 'pending')],
            ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                @if($delivery->pgi_status === 'PENDING')
                    <div class="erp-card p-5" x-data="{ barcode: '' }">
                        <form x-ref="pickForm" action="{{ route('sd.delivery.scan-pick', $delivery) }}" method="POST" class="flex flex-wrap items-end gap-2.5">
                            @csrf
                            <div class="flex-1 min-w-[220px]">
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Scan Barcode Picking ({{ $delivery->fromLocation->code }})</label>
                                <input type="text" name="barcode" x-model="barcode" required autofocus
                                       @keydown.enter.prevent="$refs.pickForm.submit()"
                                       placeholder="Scan barcode atau pilih simulasi..."
                                       class="erp-input font-mono">
                            </div>
                            <div class="w-24">
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Qty</label>
                                <input type="number" step="0.001" min="0.001" name="pick_qty" placeholder="Auto" class="erp-input font-mono text-right">
                            </div>
                            <button type="submit" class="erp-btn-primary">Pick</button>
                            <button type="button"
                                    @click="window.openBarcodeSimulator({ mode: 'available', locationId: {{ $delivery->from_location_id }}, title: 'Pilih Barcode Picking', onSelect: (code) => { barcode = code; $nextTick(() => $refs.pickForm.submit()); } })"
                                    class="erp-btn-secondary">Simulasi Scan</button>
                            <button type="button"
                                    @click="window.openCameraScanner({ onScan: (code) => { barcode = code; $nextTick(() => $refs.pickForm.submit()); } })"
                                    class="erp-btn-secondary">Kamera</button>
                        </form>
                    </div>
                @endif

                <div class="erp-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Item Pengiriman</h2>
                        @if($delivery->pgi_status === 'PENDING' && $delivery->items->sum('qty_picked') > 0)
                            <form action="{{ route('sd.delivery.reset-pick', $delivery) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Reset Picking</button>
                            </form>
                        @endif
                    </div>
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-left">Serial Scanned</th>
                                <th class="text-right">Diminta</th>
                                <th class="text-right">Di-pick</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($delivery->items as $di)
                                @php $done = $di->qty_picked >= $di->qty_required && $di->batch_id; @endphp
                                <tr>
                                    <td>
                                        <div class="font-medium text-slate-900">{{ $di->material->name }}</div>
                                        <div class="font-mono text-xs text-slate-400">{{ $di->material->code }}</div>
                                    </td>
                                    <td class="font-mono text-xs">
                                        @if($di->scanned_barcode && $di->batch)
                                            <span class="text-emerald-700 font-semibold">{{ $di->batch->serial_number }}</span>
                                            @if($di->batch->spk_number)<div class="text-amber-700">{{ $di->batch->spk_number }}</div>@endif
                                        @else
                                            <span class="text-slate-400">Belum discan</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono text-xs">{{ \App\Support\ErpFormat::qty($di->qty_required) }} {{ $di->material->base_uom }}</td>
                                    <td class="text-right font-mono text-xs font-semibold {{ $done ? 'text-emerald-700' : 'text-amber-700' }}">{{ \App\Support\ErpFormat::qty($di->qty_picked) }}</td>
                                    <td class="text-right">
                                        @if($delivery->pgi_status === 'PENDING' && ! $done && ($stockHints[$di->id] ?? collect())->isNotEmpty())
                                            @php $firstHint = $stockHints[$di->id]->first(); @endphp
                                            <form action="{{ route('sd.delivery.scan-pick', $delivery) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="barcode" value="{{ $firstHint->batch->barcode }}">
                                                <button type="submit" class="erp-btn-secondary !py-1 !px-2.5 text-xs">Scan Cepat</button>
                                            </form>
                                        @elseif($done)
                                            <x-status-badge status="PICKED" label="Selesai" />
                                        @else
                                            <span class="text-xs text-rose-600">Stok kosong</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($delivery->pgi_status === 'PENDING')
                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs text-slate-500 flex items-center gap-1.5">
                                Siap PGI
                                <x-help-tip :text="$delivery->delivery_type === 'SO' ? 'PGI otomatis mengurangi stok tersedia di gudang/toko dan mengaktifkan pembuatan Billing Invoice.' : 'PGI memindahkan stok dari lokasi asal ke status In-Transit tujuan.'" />
                            </span>
                            <form action="{{ route('sd.delivery.pgi', $delivery) }}" method="POST">
                                @csrf
                                <button type="submit" @disabled(! $delivery->isFullyPicked())
                                        class="{{ $delivery->isFullyPicked() ? 'erp-btn-mm' : 'erp-btn-secondary opacity-50 cursor-not-allowed' }}">
                                    Post Goods Issue (PGI)
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

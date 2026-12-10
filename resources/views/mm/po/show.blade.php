@extends('layouts.erp')

@section('title', $po->po_number)

@section('breadcrumb')
    <a href="{{ route('mm.po.index') }}">Pesanan (PO)</a>
    <span>/</span>
    <span class="font-mono">{{ $po->po_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $po->po_number }}</h1>
            <x-module-pill module="MM" />
            <x-status-badge :status="$po->isOverdue() ? 'OVERDUE' : $po->status" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pdf.po', $po) }}" target="_blank" class="erp-btn-pdf">Cetak PDF</a>
            @if(in_array($po->status, ['OPEN', 'PARTIAL_RECEIVED']))
                <a href="{{ route('mm.migo.index', ['tab' => 'gr_po', 'po_id' => $po->id]) }}" class="erp-btn-mm">
                    Proses Terima Barang (GR) →
                </a>
            @elseif($po->goodsReceipts->where('qc_status', 'PASSED')->isNotEmpty() && $po->status !== 'CLOSED')
                <a href="{{ route('mm.miro.index', ['gr_id' => $po->goodsReceipts->where('qc_status', 'PASSED')->first()->id]) }}" class="erp-btn-amber">
                    Verifikasi Tagihan →
                </a>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $passedGr = $po->goodsReceipts->where('qc_status', 'PASSED')->first();
        $matchedInv = $po->supplierInvoices->where('three_way_match_status', 'MATCHED')->first();
        $steps = [
            ['label' => 'Permintaan (PR)', 'meta' => $po->purchaseRequisition?->pr_number ?? 'Direct', 'state' => 'done'],
            ['label' => 'Pesanan (PO)', 'meta' => $po->po_number, 'state' => $po->status === 'CANCELLED' ? 'error' : 'done'],
            ['label' => 'Terima Barang (GR)', 'meta' => $passedGr?->gr_number, 'state' => in_array($po->status, ['RECEIVED', 'CLOSED']) ? 'done' : ($po->status === 'CANCELLED' ? 'pending' : 'current')],
            ['label' => 'Verifikasi Tagihan', 'meta' => $matchedInv?->invoice_number, 'state' => $matchedInv ? 'done' : ($passedGr ? 'current' : 'pending')],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><span class="text-slate-400 block">Pemasok</span><strong class="text-slate-900 mt-0.5 block">{{ $po->supplier->name }}</strong></div>
                    <div><span class="text-slate-400 block">Tujuan</span><strong class="text-slate-900 mt-0.5 block">{{ $po->destinationLocation->name }}</strong></div>
                    <div><span class="text-slate-400 block">Tgl Order</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $po->order_date->format('d M Y') }}</strong></div>
                    <div>
                        <span class="text-slate-400 block">Jatuh Tempo</span>
                        <strong class="font-mono mt-0.5 block {{ $po->isOverdue() ? 'text-rose-600' : 'text-slate-900' }}">{{ $po->due_date->format('d M Y') }}</strong>
                    </div>
                    @if($po->notes)
                        <div class="col-span-2 sm:col-span-4 pt-3 border-t border-slate-100 text-slate-600">{{ $po->notes }}</div>
                    @endif
                </div>

                <div class="erp-card overflow-hidden">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-right">Order</th>
                                <th class="text-right">Diterima</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($po->items as $it)
                                <tr>
                                    <td>
                                        <a href="{{ route('mm.materials.show', $it->material) }}" class="font-medium text-slate-900 hover:text-[#0a6ed1]">{{ $it->material->name }}</a>
                                        <div class="font-mono text-xs text-slate-400">{{ $it->material->code }}</div>
                                    </td>
                                    <td class="text-right font-mono text-xs tabular-nums">
                                        {{ \App\Support\ErpFormat::qty($it->qty_ordered) }} {{ $it->material->base_uom }}
                                        @if($it->alt_qty_ordered)<div class="text-slate-400">{{ \App\Support\ErpFormat::qty($it->alt_qty_ordered, 2) }} ct</div>@endif
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold text-emerald-700 tabular-nums">{{ \App\Support\ErpFormat::qty($it->qty_received) }}</td>
                                    <td class="text-right font-mono text-xs tabular-nums">{{ \App\Support\ErpFormat::rupiah($it->unit_price) }}</td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($it->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end text-sm font-semibold text-slate-900">
                        Total: <span class="font-mono ml-2">{{ \App\Support\ErpFormat::rupiah($po->total_amount) }}</span>
                    </div>
                </div>

                @if($po->goodsReceipts->isNotEmpty())
                    <div class="erp-card overflow-hidden">
                        <div class="px-6 py-3.5 border-b border-slate-100 text-sm font-semibold text-slate-900">Penerimaan Barang (GR)</div>
                        <table class="w-full erp-table">
                            <thead>
                                <tr>
                                    <th class="text-left">No. GR</th>
                                    <th class="text-left">Surat Jalan</th>
                                    <th class="text-left">Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($po->goodsReceipts as $gr)
                                    <tr>
                                        <td><a href="{{ route('mm.migo.show', $gr) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $gr->gr_number }}</a></td>
                                        <td class="font-mono text-xs text-slate-600">{{ $gr->delivery_note_ref }}</td>
                                        <td class="space-x-1"><x-status-badge :status="$gr->qc_status" /><x-status-badge :status="$gr->fi_status" /></td>
                                        <td class="text-right space-x-2">
                                            <a href="{{ route('mm.migo.show', $gr) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                                            @if($gr->qc_status === 'PASSED')
                                                <a href="{{ route('pdf.barcode.gr', $gr) }}" target="_blank" class="text-xs font-medium text-[#0a6ed1] hover:underline">Label PDF</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($po->status === 'OPEN' && $po->items->sum('qty_received') == 0)
                    <form action="{{ route('mm.po.cancel', $po) }}" method="POST" onsubmit="return confirm('Batalkan PO ini?')" class="flex justify-end">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Batalkan PO</button>
                    </form>
                @endif
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

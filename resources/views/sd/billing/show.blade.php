@extends('layouts.erp')

@section('title', $invoice->invoice_number)

@section('breadcrumb')
    <a href="{{ route('sd.billing.index') }}">Invoice &amp; Piutang</a>
    <span>/</span>
    <span class="font-mono">{{ $invoice->invoice_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $invoice->invoice_number }}</h1>
            <x-module-pill module="SD" />
            <x-status-badge :status="$invoice->ar_status" />
            @if($invoice->fi_ar_posted)
                <x-status-badge status="POSTED_AR" />
            @endif
        </div>
        <a href="{{ route('pdf.invoice', $invoice) }}" target="_blank" class="erp-btn-pdf">Cetak Invoice PDF</a>
    </div>
@endsection

@section('content')
    @php
        $steps = [
            ['label' => 'Sales Order', 'meta' => $invoice->salesOrder->so_number, 'state' => 'done'],
            ['label' => 'Delivery & PGI', 'meta' => $invoice->delivery->delivery_number, 'state' => 'done'],
            ['label' => 'Billing Invoice', 'meta' => $invoice->invoice_number, 'state' => 'done'],
            ['label' => 'Pelunasan', 'meta' => $invoice->paid_at?->format('d M'), 'state' => $invoice->ar_status === 'PAID' ? 'done' : 'current'],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><span class="text-slate-400 block">Pelanggan</span><strong class="text-slate-900 mt-0.5 block">{{ $invoice->customer->name }}</strong></div>
                    <div><span class="text-slate-400 block">Jatuh Tempo</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $invoice->due_date->format('d M Y') }}</strong></div>
                    <div><span class="text-slate-400 block">Dibayar</span><strong class="font-mono text-emerald-700 mt-0.5 block">{{ \App\Support\ErpFormat::rupiah($invoice->paid_amount) }}</strong></div>
                    <div><span class="text-slate-400 block">Sisa Piutang</span><strong class="font-mono {{ $invoice->outstandingAmount() > 0 ? 'text-amber-700' : 'text-emerald-700' }} mt-0.5 block">{{ \App\Support\ErpFormat::rupiah($invoice->outstandingAmount()) }}</strong></div>
                </div>

                {{-- Itemized Jewelry Traceability Table --}}
                <div class="erp-card overflow-hidden">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Item &amp; Kadar</th>
                                <th class="text-left">Serial &amp; SPK</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->salesOrder->items as $item)
                                @php
                                    $delItem = $invoice->delivery->items->firstWhere('so_item_id', $item->id);
                                    $batch = $delItem?->batch ?? $item->batch;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="font-medium text-slate-900">{{ $item->material->name }}</div>
                                        <div class="font-mono text-xs text-slate-400">
                                            {{ $item->purity > 0 ? $item->material->karatLabel().' · '.\App\Support\ErpFormat::qty($item->weight_gram, 2).'g' : $item->material->code }}
                                        </div>
                                    </td>
                                    <td class="font-mono text-xs">
                                        <div class="text-slate-800 font-semibold">{{ $batch?->serial_number ?? '-' }}</div>
                                        @if($batch?->spk_number)<div class="text-amber-700">{{ $batch->spk_number }}</div>@endif
                                    </td>
                                    <td class="text-right font-mono text-xs">{{ \App\Support\ErpFormat::qty($item->qty) }} {{ $item->material->base_uom }}</td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums">
                                        {{ \App\Support\ErpFormat::rupiah($item->subtotal) }}
                                        @if($item->purity > 0 && $item->metal_price_per_gram > 0)
                                            <x-help-tip :text="'Logam: '.\App\Support\ErpFormat::rupiah($item->metalValue()).' + Ongkos: '.\App\Support\ErpFormat::rupiah($item->making_charge).' + Batu: '.\App\Support\ErpFormat::rupiah($item->stone_value)" />
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end text-sm font-semibold text-slate-900">
                        Total Tagihan: <span class="font-mono ml-2">{{ \App\Support\ErpFormat::rupiah($invoice->total_amount) }}</span>
                    </div>
                </div>

                @if($invoice->ar_status !== 'PAID')
                    <div class="erp-card p-6 space-y-4">
                        <h3 class="text-sm font-semibold text-slate-900">Catat Pembayaran</h3>
                        <form action="{{ route('sd.billing.pay', $invoice) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            @csrf
                            <div class="md:col-span-4">
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Nominal (Rp) *</label>
                                <input type="number" step="1" min="1" max="{{ round($invoice->outstandingAmount()) }}"
                                       name="amount" value="{{ round($invoice->outstandingAmount()) }}" required class="erp-input font-mono text-right font-semibold">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Metode *</label>
                                <select name="payment_method" required class="erp-input text-xs">
                                    <option value="Transfer BCA">Transfer BCA</option>
                                    <option value="Transfer Mandiri">Transfer Mandiri</option>
                                    <option value="QRIS / EDC Debit">QRIS / EDC</option>
                                    <option value="Tunai (Cash)">Tunai</option>
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                                <input type="text" name="payment_notes" placeholder="Opsional" class="erp-input text-xs">
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="inline-flex items-center justify-center w-full py-2 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs transition">Simpan</button>
                            </div>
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

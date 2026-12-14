@extends('layouts.erp')

@section('title', $so->so_number)

@section('breadcrumb')
    <a href="{{ route('sd.so.index') }}">Sales Order</a>
    <span>/</span>
    <span class="font-mono">{{ $so->so_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $so->so_number }}</h1>
            <x-module-pill module="SD" />
            <x-status-badge :status="$so->status" />
            @if($so->availability_status === 'SHORTAGE_PR_TRIGGERED' && $so->status === 'OPEN')
                <x-status-badge status="SHORTAGE_PR_TRIGGERED" />
            @endif
            @if($so->pp_status || $so->pp_promise_date || $so->pp_spk_number)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                    <span>Produksi PP: {{ $so->pp_status ?? 'Terjadwal' }}</span>
                    @if($so->pp_promise_date)
                        <span>· Promise: {{ $so->pp_promise_date->format('d M Y') }}</span>
                    @endif
                    @if($so->pp_spk_number)
                        <span class="font-mono">· {{ $so->pp_spk_number }}</span>
                    @endif
                </span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($so->hasShortage() && $so->triggeredRequisitions->whereNotIn('status',['REJECTED'])->isEmpty())
                <form action="{{ route('sd.so.trigger-pr', $so) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-amber">Buat PR Otomatis ke MM</button>
                </form>
            @endif

            @if($so->status === 'OPEN')
                @php $do = $so->outboundDeliveries->first(); @endphp
                @if($do)
                    <a href="{{ route('sd.delivery.show', $do) }}" class="erp-btn-sd">Lanjut ke Pengiriman (Picking &amp; PGI) →</a>
                @else
                    <form action="{{ route('sd.delivery.create-from-so', $so) }}" method="POST">
                        @csrf
                        <button type="submit" class="erp-btn-sd">Lanjut ke Pengiriman (Picking &amp; PGI) →</button>
                    </form>
                @endif
            @elseif($so->status === 'DELIVERED' && $so->outboundDeliveries->first())
                <form action="{{ route('sd.billing.from-delivery', $so->outboundDeliveries->first()) }}" method="POST">
                    @csrf
                    <button type="submit" class="erp-btn-sd">Terbitkan Billing Invoice →</button>
                </form>
            @elseif($so->billingInvoice)
                <a href="{{ route('sd.billing.show', $so->billingInvoice) }}" class="erp-btn-sd">Buka {{ $so->billingInvoice->invoice_number }} →</a>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $do = $so->outboundDeliveries->first();
        $inv = $so->billingInvoice;
        $steps = [
            ['label' => 'Sales Order', 'meta' => $so->so_number, 'state' => 'done'],
            ['label' => 'Delivery & PGI', 'meta' => $do?->delivery_number, 'state' => in_array($so->status, ['DELIVERED', 'BILLED', 'PAID']) ? 'done' : 'current'],
            ['label' => 'Billing Invoice', 'meta' => $inv?->invoice_number, 'state' => in_array($so->status, ['BILLED', 'PAID']) ? 'done' : ($so->status === 'DELIVERED' ? 'current' : 'pending')],
            ['label' => 'Lunas', 'meta' => $inv?->paid_at?->format('d M'), 'state' => $so->status === 'PAID' ? 'done' : ($so->status === 'BILLED' ? 'current' : 'pending')],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        @if($so->triggeredRequisitions->isNotEmpty())
            <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-900">
                <div>
                    <span class="font-semibold">PR Terkait:</span>
                    @foreach($so->triggeredRequisitions as $tpr)
                        <a href="{{ route('mm.pr.show', $tpr) }}" class="ml-1.5 font-mono font-semibold text-[#0a6ed1] hover:underline">{{ $tpr->pr_number }}</a>
                        <x-status-badge :status="$tpr->status" class="ml-1" />
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><span class="text-slate-400 block">Pelanggan</span><strong class="text-slate-900 mt-0.5 block">{{ $so->customer->name }}</strong></div>
                    <div><span class="text-slate-400 block">Lokasi</span><strong class="text-slate-900 mt-0.5 block">{{ $so->salesLocation->name }}</strong></div>
                    <div><span class="text-slate-400 block">Tanggal</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $so->order_date->format('d M Y') }}</strong></div>
                    <div><span class="text-slate-400 block">Termin</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $so->customer->paymentTermLabel() }}</strong></div>
                    @if($so->notes)
                        <div class="col-span-2 sm:col-span-4 pt-3 border-t border-slate-100 text-slate-600">{{ $so->notes }}</div>
                    @endif
                </div>

                <div class="erp-card overflow-hidden">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Item &amp; Serial</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Harga Satuan</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($so->items as $it)
                                <tr>
                                    <td>
                                        <div class="font-medium text-slate-900">{{ $it->material->name }}</div>
                                        <div class="font-mono text-xs text-slate-400">
                                            {{ $it->batch?->serial_number ?? $it->material->code }}
                                            @if($it->batch?->spk_number) · <span class="text-amber-700">{{ $it->batch->spk_number }}</span>@endif
                                        </div>
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold">{{ \App\Support\ErpFormat::qty($it->qty) }} {{ $it->material->base_uom }}</td>
                                    <td class="text-right font-mono text-xs tabular-nums">
                                        {{ \App\Support\ErpFormat::rupiah($it->unit_price) }}
                                        @if($it->purity > 0 && $it->metal_price_per_gram > 0)
                                            <x-help-tip :text="'Logam: '.\App\Support\ErpFormat::rupiah($it->metalValue()).' + Ongkos: '.\App\Support\ErpFormat::rupiah($it->making_charge).' + Batu: '.\App\Support\ErpFormat::rupiah($it->stone_value)" />
                                        @endif
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($it->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end text-sm font-semibold text-slate-900">
                        Total: <span class="font-mono ml-2">{{ \App\Support\ErpFormat::rupiah($so->total_amount) }}</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

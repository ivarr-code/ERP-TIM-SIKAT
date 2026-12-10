@extends('layouts.erp')

@section('title', $sto->sto_number)

@section('breadcrumb')
    <a href="{{ route('mm.sto.index') }}">Pindah Stok (STO)</a>
    <span>/</span>
    <span class="font-mono">{{ $sto->sto_number }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 font-mono">{{ $sto->sto_number }}</h1>
            <x-module-pill module="MM" />
            <x-status-badge :status="$sto->status" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php $existingDo = $sto->outboundDeliveries->first(); @endphp
            @if($existingDo)
                <a href="{{ route('pdf.delivery', $existingDo) }}" target="_blank" class="erp-btn-pdf">Surat Jalan PDF</a>
            @endif
            @if($sto->status === 'OPEN')
                @if($existingDo)
                    <a href="{{ route('sd.delivery.show', $existingDo) }}" class="erp-btn-sd">Lanjut Picking &amp; PGI →</a>
                @else
                    <form action="{{ route('sd.delivery.create-from-sto', $sto) }}" method="POST">
                        @csrf
                        <button type="submit" class="erp-btn-sd">Proses Pengiriman &amp; PGI →</button>
                    </form>
                @endif
            @elseif($sto->status === 'DELIVERED_IN_TRANSIT')
                <a href="{{ route('mm.migo.index', ['tab' => 'gr_sto', 'sto_id' => $sto->id]) }}" class="erp-btn-mm">
                    Terima Barang di {{ $sto->toLocation->code }} →
                </a>
            @endif
        </div>
    </div>
@endsection

@section('content')
    @php
        $do = $sto->outboundDeliveries->first();
        $gr = $sto->goodsReceipts->first();
        $steps = [
            ['label' => 'STO Dibuat', 'meta' => $sto->sto_number, 'state' => 'done'],
            ['label' => 'Pengiriman & PGI', 'meta' => $do?->delivery_number, 'state' => in_array($sto->status, ['DELIVERED_IN_TRANSIT', 'RECEIVED']) ? 'done' : 'current'],
            ['label' => 'Diterima Cabang', 'meta' => $gr?->gr_number, 'state' => $sto->status === 'RECEIVED' ? 'done' : ($sto->status === 'DELIVERED_IN_TRANSIT' ? 'current' : 'pending')],
        ];
    @endphp

    <div class="space-y-6">
        <x-workflow-stepper :steps="$steps" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6">
                <div class="erp-card p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><span class="text-slate-400 block">Dari</span><strong class="text-slate-900 mt-0.5 block">{{ $sto->fromLocation->name }}</strong></div>
                    <div><span class="text-slate-400 block">Tujuan</span><strong class="text-slate-900 mt-0.5 block">{{ $sto->toLocation->name }}</strong></div>
                    <div><span class="text-slate-400 block">Tanggal</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $sto->order_date->format('d M Y') }}</strong></div>
                    <div><span class="text-slate-400 block">Estimasi Tiba</span><strong class="font-mono text-slate-900 mt-0.5 block">{{ $sto->expected_date?->format('d M Y') ?? '-' }}</strong></div>
                </div>

                <div class="erp-card overflow-hidden">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-left">Serial / SPK</th>
                                <th class="text-right">Diminta</th>
                                <th class="text-right">Dikirim</th>
                                <th class="text-right">Diterima</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sto->items as $it)
                                <tr>
                                    <td>
                                        <div class="font-medium text-slate-900">{{ $it->material->name }}</div>
                                        <div class="font-mono text-xs text-slate-400">{{ $it->material->code }}</div>
                                    </td>
                                    <td class="font-mono text-xs">
                                        <div class="text-slate-800 font-medium">{{ $it->batch?->serial_number ?? '-' }}</div>
                                        @if($it->batch?->spk_number)<div class="text-amber-700">{{ $it->batch->spk_number }}</div>@endif
                                    </td>
                                    <td class="text-right font-mono text-xs">{{ \App\Support\ErpFormat::qty($it->qty_requested) }} {{ $it->material->base_uom }}</td>
                                    <td class="text-right font-mono text-xs font-semibold text-[#0a6ed1]">{{ \App\Support\ErpFormat::qty($it->qty_shipped) }}</td>
                                    <td class="text-right font-mono text-xs font-semibold text-emerald-700">{{ \App\Support\ErpFormat::qty($it->qty_received) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-4">
                <x-document-flow :flows="$flows" />
            </div>
        </div>
    </div>
@endsection

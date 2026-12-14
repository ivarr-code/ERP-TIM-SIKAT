@extends('layouts.erp')

@section('title', 'Pengiriman & PGI')

@section('breadcrumb')
    <span>Penjualan</span><span>/</span><span>Pengiriman &amp; PGI</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Pengiriman &amp; PGI</h1>
            <x-module-pill module="SD" />
            <x-help-tip text="Picking barcode & Post Goods Issue (PGI) untuk pesanan pelanggan (SO) maupun pindah stok antar cabang (STO)." />
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Pending Creation Queues --}}
        @if($openSos->isNotEmpty() || $openStos->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if($openSos->isNotEmpty())
                    <div class="erp-card p-5 space-y-3">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">SO Menunggu Delivery ({{ $openSos->count() }})</div>
                        <div class="divide-y divide-slate-100">
                            @foreach($openSos as $so)
                                <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <a href="{{ route('sd.so.show', $so) }}" class="font-mono font-semibold text-[#0a6ed1] hover:underline">{{ $so->so_number }}</a>
                                        <div class="text-slate-500 truncate">{{ $so->customer->name }} · {{ $so->salesLocation->code }}</div>
                                    </div>
                                    <form action="{{ route('sd.delivery.create-from-so', $so) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="erp-btn-primary !py-1.5 !px-3 text-xs">+ Delivery</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($openStos->isNotEmpty())
                    <div class="erp-card p-5 space-y-3">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">STO Menunggu Kirim ({{ $openStos->count() }})</div>
                        <div class="divide-y divide-slate-100">
                            @foreach($openStos as $sto)
                                <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <a href="{{ route('mm.sto.show', $sto) }}" class="font-mono font-semibold text-[#0a6ed1] hover:underline">{{ $sto->sto_number }}</a>
                                        <div class="text-slate-500 font-mono">{{ $sto->fromLocation->code }} → {{ $sto->toLocation->code }}</div>
                                    </div>
                                    <form action="{{ route('sd.delivery.create-from-sto', $sto) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="erp-btn-primary !py-1.5 !px-3 text-xs">+ Delivery</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Clean 6-Column Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Delivery</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Tujuan &amp; Ref</th>
                            <th class="text-left">Picking</th>
                            <th class="text-left">Status PGI</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $do)
                            <tr>
                                <td>
                                    <a href="{{ route('sd.delivery.show', $do) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $do->delivery_number }}</a>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $do->delivery_type }}</div>
                                </td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $do->delivery_date->format('d M Y') }}</td>
                                <td class="text-xs">
                                    @if($do->delivery_type === 'SO' && isset($soMap[$do->reference_id]))
                                        @php $refSo = $soMap[$do->reference_id]; @endphp
                                        <div class="font-medium text-slate-900">{{ $refSo->customer->name }}</div>
                                        <div class="font-mono text-slate-400">{{ $refSo->so_number }}</div>
                                    @elseif($do->delivery_type === 'STO' && isset($stoMap[$do->reference_id]))
                                        @php $refSto = $stoMap[$do->reference_id]; @endphp
                                        <div class="font-mono font-medium text-slate-900">{{ $do->fromLocation->code }} → {{ $do->toLocation?->code }}</div>
                                        <div class="font-mono text-slate-400">{{ $refSto->sto_number }}</div>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$do->picking_status" /></td>
                                <td><x-status-badge :status="$do->pgi_status" /></td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('sd.delivery.show', $do) }}"
                                       class="{{ $do->pgi_status === 'PENDING' ? 'px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold' : 'text-slate-600 hover:text-blue-600 font-medium' }} text-xs">
                                        {{ $do->pgi_status === 'PENDING' ? 'Picking / PGI' : 'Detail' }}
                                    </a>
                                    <a href="{{ route('pdf.delivery', $do) }}" target="_blank" class="text-xs text-slate-400 hover:text-slate-700">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada dokumen pengiriman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($deliveries->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $deliveries->links() }}</div>
            @endif
        </div>
    </div>
@endsection

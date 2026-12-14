@extends('layouts.erp')

@section('title', 'Sales Order')

@section('breadcrumb')
    <span>Penjualan</span><span>/</span><span>Kasir / Sales Order</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Sales Order</h1>
            <x-module-pill module="SD" />
        </div>
        <a href="{{ route('sd.so.create') }}" class="erp-btn-sd">+ Penjualan Baru (POS)</a>
    </div>
@endsection

@section('content')
    <div class="space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-2.5">
            <select name="status" onchange="this.form.submit()" class="erp-input !w-auto">
                <option value="ALL">Semua Status</option>
                @foreach(['OPEN' => 'Terbuka', 'DELIVERED' => 'Terkirim', 'BILLED' => 'Tertagih', 'PAID' => 'Lunas'] as $st => $lbl)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $lbl }}</option>
                @endforeach
            </select>
            <select name="channel" onchange="this.form.submit()" class="erp-input !w-auto">
                <option value="ALL">Semua Channel</option>
                @foreach(['STORE' => 'Toko Pusat', 'BRANCH' => 'Cabang', 'EVENT' => 'Pameran'] as $ch => $lbl)
                    <option value="{{ $ch }}" @selected(request('channel') === $ch)>{{ $lbl }}</option>
                @endforeach
            </select>
        </form>

        {{-- Clean 6-Column Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. SO</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Pelanggan &amp; Lokasi</th>
                            <th class="text-right">Total</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $so)
                            <tr>
                                <td>
                                    <a href="{{ route('sd.so.show', $so) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $so->so_number }}</a>
                                    <div class="text-xs text-slate-400">{{ $so->items->count() }} item</div>
                                </td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $so->order_date->format('d M Y') }}</td>
                                <td class="text-xs">
                                    <div class="font-medium text-slate-900">{{ $so->customer->name }}</div>
                                    <div class="text-slate-400">{{ $so->salesLocation->name }}</div>
                                </td>
                                <td class="text-right font-mono text-xs font-semibold text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($so->total_amount) }}</td>
                                <td class="space-x-1">
                                    <x-status-badge :status="$so->status" />
                                    @if($so->availability_status === 'SHORTAGE_PR_TRIGGERED' && $so->status === 'OPEN')
                                        <x-status-badge status="SHORTAGE_PR_TRIGGERED" />
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    @if($so->status === 'OPEN' && $so->outboundDeliveries->isEmpty())
                                        <form action="{{ route('sd.delivery.create-from-so', $so) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Kirim</button>
                                        </form>
                                    @elseif($so->billingInvoice)
                                        <a href="{{ route('sd.billing.show', $so->billingInvoice) }}" class="text-xs font-medium text-emerald-700 hover:underline">Invoice</a>
                                    @endif
                                    <a href="{{ route('sd.so.show', $so) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada sales order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection

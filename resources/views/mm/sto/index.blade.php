@extends('layouts.erp')

@section('title', 'Pindah Stok (STO)')

@section('breadcrumb')
    <span>Gudang &amp; Stok</span><span>/</span><span>Pindah Stok (STO)</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Pindah Stok (STO)</h1>
            <x-module-pill module="MM" />
            <x-help-tip text="Alur transfer antar lokasi: Buat STO → Pengiriman & PGI (stok jadi In-Transit) → Terima Barang di cabang tujuan." />
        </div>
        <a href="{{ route('mm.sto.create') }}" class="erp-btn-mm">+ Pindah Stok Baru</a>
    </div>
@endsection

@section('content')
    <div class="erp-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full erp-table">
                <thead>
                    <tr>
                        <th class="text-left">No. STO</th>
                        <th class="text-left">Tanggal</th>
                        <th class="text-left">Rute</th>
                        <th class="text-left">Item</th>
                        <th class="text-left">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stos as $sto)
                        <tr>
                            <td><a href="{{ route('mm.sto.show', $sto) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $sto->sto_number }}</a></td>
                            <td class="text-xs text-slate-600 whitespace-nowrap">{{ $sto->order_date->format('d M Y') }}</td>
                            <td class="text-xs">
                                <span class="font-mono font-semibold text-slate-700">{{ $sto->fromLocation->code }}</span>
                                <span class="text-slate-400 mx-1">→</span>
                                <span class="font-mono font-semibold text-[#0a6ed1]">{{ $sto->toLocation->code }}</span>
                            </td>
                            <td class="text-xs text-slate-700">
                                {{ $sto->items->first()?->material->name }}
                                @if($sto->items->count() > 1) <span class="text-slate-400">+{{ $sto->items->count() - 1 }} lainnya</span> @endif
                            </td>
                            <td><x-status-badge :status="$sto->status" /></td>
                            <td class="text-right whitespace-nowrap space-x-2">
                                @if($sto->status === 'OPEN')
                                    <form action="{{ route('sd.delivery.create-from-sto', $sto) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Kirim (PGI)</button>
                                    </form>
                                @elseif($sto->status === 'DELIVERED_IN_TRANSIT')
                                    <a href="{{ route('mm.migo.index', ['tab' => 'gr_sto', 'sto_id' => $sto->id]) }}"
                                       class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Terima</a>
                                @endif
                                <a href="{{ route('mm.sto.show', $sto) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada dokumen pindah stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stos->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $stos->links() }}</div>
        @endif
    </div>
@endsection

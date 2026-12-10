@extends('layouts.erp')

@section('title', 'Riwayat Dokumen')

@section('breadcrumb')
    <span>Penjualan</span><span>/</span><span>Riwayat Dokumen</span>
@endsection

@section('page-header')
    <div class="flex items-center gap-2.5">
        <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Riwayat Dokumen</h1>
        <x-module-pill module="SD" />
    </div>
@endsection

@section('content')
    <div class="space-y-5">
        <form method="GET" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach(['ALL' => 'Semua', 'SO' => 'Penjualan (SO)', 'STO' => 'Pindah Stok', 'PO' => 'Pesanan (PO)', 'PR' => 'Permintaan (PR)'] as $k => $lbl)
                    <a href="{{ route('sd.docflow.index', ['type' => $k, 'q' => $q]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $type === $k ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
            <div class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nomor dokumen..." class="erp-input !w-60 font-mono text-xs">
                <button type="submit" class="erp-btn-secondary">Cari</button>
            </div>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @forelse($grouped as $chain)
                <x-document-flow :flows="$chain['flows']" :title="$chain['root_number']" />
            @empty
                <div class="lg:col-span-2 erp-card p-12 text-center text-xs text-slate-400">
                    Tidak ada riwayat dokumen ditemukan.
                </div>
            @endforelse
        </div>
    </div>
@endsection

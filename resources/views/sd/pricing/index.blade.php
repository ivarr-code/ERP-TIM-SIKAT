@extends('layouts.erp')

@section('title', 'Harga Logam Harian')

@section('breadcrumb')
    <span>Master Data</span><span>/</span><span>Harga Logam Harian</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Harga Logam Harian</h1>
            <x-module-pill module="SD" />
            <x-help-tip text="Formula harga otomatis di POS: (Berat × Kadar/1000 × Harga Harian) + Ongkos Buat + Nilai Batu." />
        </div>
        <a href="{{ route('sd.so.create') }}" class="erp-btn-sd">Buka Kasir / POS →</a>
    </div>
@endsection

@section('content')
    <div x-data="{ tab: 'sim' }" class="space-y-6">
        {{-- 2 Clean Metal Price Cards --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="erp-card border-t-4 border-t-amber-500 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-amber-700">Emas Murni (Au 999)</div>
                        <div class="mt-1 font-display text-2xl font-bold text-slate-900 font-mono tabular-nums">
                            {{ \App\Support\ErpFormat::rupiah($current['gold']->price_per_gram ?? 0) }} <span class="text-xs font-sans font-normal text-slate-400">/ gram</span>
                        </div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-amber-500 text-white font-mono font-bold text-sm flex items-center justify-center shadow-xs">Au</span>
                </div>
                <form action="{{ route('sd.pricing.store') }}" method="POST" class="pt-4 border-t border-slate-100 grid grid-cols-12 gap-2.5 items-end">
                    @csrf
                    <input type="hidden" name="metal_type" value="gold">
                    <input type="hidden" name="purity" value="999">
                    <div class="col-span-5">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Harga Baru</label>
                        <input type="number" step="1000" name="price_per_gram" value="{{ $current['gold']->price_per_gram ?? 1500000 }}" required class="erp-input font-mono text-xs">
                    </div>
                    <div class="col-span-4">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Efektif</label>
                        <input type="date" name="effective_date" value="{{ now()->toDateString() }}" required class="erp-input font-mono text-xs">
                    </div>
                    <div class="col-span-3">
                        <button type="submit" class="erp-btn-amber w-full">Simpan</button>
                    </div>
                </form>
            </div>

            <div class="erp-card border-t-4 border-t-slate-500 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-slate-600">Perak Murni (Ag 999)</div>
                        <div class="mt-1 font-display text-2xl font-bold text-slate-900 font-mono tabular-nums">
                            {{ \App\Support\ErpFormat::rupiah($current['silver']->price_per_gram ?? 0) }} <span class="text-xs font-sans font-normal text-slate-400">/ gram</span>
                        </div>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-slate-600 text-white font-mono font-bold text-sm flex items-center justify-center shadow-xs">Ag</span>
                </div>
                <form action="{{ route('sd.pricing.store') }}" method="POST" class="pt-4 border-t border-slate-100 grid grid-cols-12 gap-2.5 items-end">
                    @csrf
                    <input type="hidden" name="metal_type" value="silver">
                    <input type="hidden" name="purity" value="999">
                    <div class="col-span-5">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Harga Baru</label>
                        <input type="number" step="500" name="price_per_gram" value="{{ $current['silver']->price_per_gram ?? 22000 }}" required class="erp-input font-mono text-xs">
                    </div>
                    <div class="col-span-4">
                        <label class="block text-[11px] font-medium text-slate-500 mb-1">Efektif</label>
                        <input type="date" name="effective_date" value="{{ now()->toDateString() }}" required class="erp-input font-mono text-xs">
                    </div>
                    <div class="col-span-3">
                        <button type="submit" class="erp-btn-primary w-full">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabs: Simulation vs History --}}
        <div class="flex items-center gap-2 border-b border-slate-200">
            <button type="button" @click="tab = 'sim'" :class="tab === 'sim' ? 'border-[#0a6ed1] text-[#0a6ed1]' : 'border-transparent text-slate-500'"
                    class="px-4 py-2.5 text-xs font-semibold border-b-2 transition">Simulasi Harga Jual ({{ $fgSimulation->count() }})</button>
            <button type="button" @click="tab = 'hist'" :class="tab === 'hist' ? 'border-[#0a6ed1] text-[#0a6ed1]' : 'border-transparent text-slate-500'"
                    class="px-4 py-2.5 text-xs font-semibold border-b-2 transition">Riwayat Kurs ({{ $history->count() }})</button>
        </div>

        {{-- 6-Column Simulation Table --}}
        <div x-show="tab === 'sim'" class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">Produk</th>
                            <th class="text-left">Kadar &amp; Berat</th>
                            <th class="text-right">Nilai Logam</th>
                            <th class="text-right">Ongkos</th>
                            <th class="text-right">Batu</th>
                            <th class="text-right">Harga Jual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fgSimulation as $m)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-900">{{ $m->name }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $m->code }}</div>
                                </td>
                                <td class="text-xs text-slate-600 font-mono">
                                    {{ strtoupper($m->metal_type) }} {{ $m->purity }} · {{ \App\Support\ErpFormat::qty($m->calc['weight_gram'], 2) }}g
                                </td>
                                <td class="text-right font-mono text-xs tabular-nums">{{ \App\Support\ErpFormat::rupiah($m->calc['metal_value']) }}</td>
                                <td class="text-right font-mono text-xs tabular-nums">{{ \App\Support\ErpFormat::rupiah($m->calc['making_charge']) }}</td>
                                <td class="text-right font-mono text-xs tabular-nums">{{ \App\Support\ErpFormat::rupiah($m->calc['stone_value']) }}</td>
                                <td class="text-right font-mono text-xs font-bold text-[#0a6ed1] tabular-nums">{{ \App\Support\ErpFormat::rupiah($m->calc['unit_price']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 4-Column History Table --}}
        <div x-show="tab === 'hist'" x-cloak class="erp-card overflow-hidden">
            <table class="w-full erp-table">
                <thead>
                    <tr>
                        <th class="text-left">Tanggal</th>
                        <th class="text-left">Logam</th>
                        <th class="text-right">Harga / Gram</th>
                        <th class="text-left">Diubah Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($history as $h)
                        <tr>
                            <td class="font-mono text-xs text-slate-700">{{ $h->effective_date->format('d M Y') }}</td>
                            <td class="text-xs font-medium text-slate-800">{{ $h->metalLabel() }} {{ $h->purity }}</td>
                            <td class="text-right font-mono text-xs font-semibold tabular-nums">{{ \App\Support\ErpFormat::rupiah($h->price_per_gram) }}</td>
                            <td class="text-xs text-slate-500">{{ $h->updater?->name ?? 'System' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@extends('layouts.erp')

@section('title', 'Beranda')

@section('breadcrumb')
    <span class="font-semibold text-white">Beranda</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-slate-900 tracking-tight">Halo, {{ explode(' ', auth()->user()->name)[0] }}</h1>

        {{-- Both Daily Metal Prices Side-by-Side --}}
        <a href="{{ route('sd.pricing.index') }}"
           class="inline-flex flex-wrap items-center gap-3 px-4 py-2 rounded-full bg-white border border-slate-200/90 shadow-sm hover:border-amber-400 transition text-xs">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                <span class="text-slate-600 font-medium">Emas 999:</span>
                <strong class="font-mono text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($metalPrices['gold']->price_per_gram ?? 0) }}/g</strong>
            </span>
            <span class="h-3.5 w-px bg-slate-200"></span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                <span class="text-slate-600 font-medium">Perak 999:</span>
                <strong class="font-mono text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($metalPrices['silver']->price_per_gram ?? 0) }}/g</strong>
            </span>
        </a>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- ROW 1 — 4 COLOR-CODED KPI CARDS (TOP ACCENT BORDERS) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Card 1: Total Nilai Stok (Emerald) --}}
            <a href="{{ route('mm.stock.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-emerald-500 p-5 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Total Nilai Stok</span>
                    <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-2xl font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($totalStockValue) }}
                </div>
            </a>

            {{-- Card 2: PO Aktif / Terlambat (Rose) --}}
            <a href="{{ route('mm.po.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-rose-500 p-5 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">PO Aktif / Terlambat</span>
                    <span class="w-9 h-9 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline justify-between gap-2">
                    <div class="font-display text-2xl font-bold tabular-nums tracking-tight flex items-baseline gap-1.5">
                        <span class="text-slate-900">{{ $openPoCount }}</span>
                        <span class="text-slate-300 text-lg font-normal">/</span>
                        <span class="text-rose-600">{{ $overduePos->count() }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-50 text-emerald-700">{{ $openPoCount }} Aktif</span>
                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-rose-50 text-rose-700">{{ $overduePos->count() }} Terlambat</span>
                    </div>
                </div>
            </a>

            {{-- Card 3: Penjualan Hari Ini (Blue) --}}
            <a href="{{ route('sd.so.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-blue-500 p-5 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Penjualan Hari Ini</span>
                    <span class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-2xl font-bold text-slate-900 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($todaySales) }}
                </div>
            </a>

            {{-- Card 4: Piutang Belum Lunas AR (Teal) --}}
            <a href="{{ route('sd.billing.index') }}"
               class="bg-white rounded-xl shadow-sm border border-slate-200 border-t-4 border-t-teal-500 p-5 hover:shadow-md transition block">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Piutang Belum Lunas (AR)</span>
                    <span class="w-9 h-9 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-3 font-display text-2xl font-bold text-teal-700 tabular-nums tracking-tight">
                    {{ \App\Support\ErpFormat::rupiah($totalArOutstanding) }}
                </div>
            </a>
        </section>

        {{-- ROW 2 — MULAI TRANSAKSI (3 DISTINCT COLOR-CODED ACTION CARDS) --}}
        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Mulai Transaksi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- SD: Penjualan / POS --}}
                <a href="{{ route('sd.so.create') }}"
                   class="group bg-blue-50/50 hover:bg-blue-50 border border-blue-200/80 border-t-4 border-t-blue-600 rounded-xl p-5 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-blue-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-blue-700 truncate">Penjualan / POS (Scan)</div>
                            <div class="text-xs text-slate-600 mt-0.5 truncate">Buat Sales Order baru</div>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-blue-100 text-blue-700 font-semibold text-[11px] shrink-0">SD MODULE</span>
                </a>

                {{-- MM: Terima Barang --}}
                <a href="{{ route('mm.migo.index') }}"
                   class="group bg-emerald-50/50 hover:bg-emerald-50 border border-emerald-200/80 border-t-4 border-t-emerald-500 rounded-xl p-5 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-emerald-500 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-emerald-700 truncate">Terima Barang (GR)</div>
                            <div class="text-xs text-slate-600 mt-0.5 truncate">Dari PO atau STO cabang</div>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-700 font-semibold text-[11px] shrink-0">MM MODULE</span>
                </a>

                {{-- MM: Pesanan Pembelian (PR) --}}
                <a href="{{ route('mm.pr.create') }}"
                   class="group bg-amber-50/50 hover:bg-amber-50 border border-amber-200/80 border-t-4 border-t-amber-500 rounded-xl p-5 shadow-sm hover:shadow-md transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <span class="w-10 h-10 rounded-lg bg-amber-500 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 group-hover:text-amber-800 truncate">Pesanan Pembelian (PR)</div>
                            <div class="text-xs text-slate-600 mt-0.5 truncate">Ajukan pengadaan baru</div>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 font-semibold text-[11px] shrink-0">MM MODULE</span>
                </a>
            </div>
        </section>

        {{-- ROW 3 — BOTTOM 2 PANELS (SOLID SEMANTIC ACTION BUTTONS) --}}
        @php
            $todos = [];

            if ($pendingPrCount > 0) {
                $todos[] = [
                    'dot' => 'bg-amber-500',
                    'btnClass' => 'bg-amber-500 hover:bg-amber-600 text-white',
                    'title' => "{$pendingPrCount} PR Menunggu Persetujuan",
                    'sub' => 'Perlu disetujui Manager sebelum menjadi PO',
                    'btn' => 'Review',
                    'url' => route('mm.pr.index', ['status' => 'PENDING_APPROVAL']),
                ];
            }

            if ($overduePos->isNotEmpty()) {
                $firstOverdue = $overduePos->first();
                $todos[] = [
                    'dot' => 'bg-rose-500',
                    'btnClass' => 'bg-rose-500 hover:bg-rose-600 text-white',
                    'title' => "{$overduePos->count()} PO Terlambat",
                    'sub' => "{$firstOverdue->po_number} • {$firstOverdue->supplier->name} (telat {$firstOverdue->daysOverdue()} hari)",
                    'btn' => 'Lihat',
                    'url' => route('mm.po.index', ['filter' => 'overdue']),
                ];
            }

            foreach ($stoInTransit as $sto) {
                $todos[] = [
                    'dot' => 'bg-blue-600',
                    'btnClass' => 'bg-blue-600 hover:bg-blue-700 text-white',
                    'title' => "STO Dalam Perjalanan ke {$sto->toLocation->name}",
                    'sub' => "{$sto->sto_number} • {$sto->fromLocation->code} → {$sto->toLocation->code}",
                    'btn' => 'Terima Barang',
                    'url' => route('mm.migo.index', ['tab' => 'gr_sto', 'sto_id' => $sto->id]),
                ];
            }

            if ($pendingDeliveryCount > 0) {
                $todos[] = [
                    'dot' => 'bg-blue-600',
                    'btnClass' => 'bg-blue-600 hover:bg-blue-700 text-white',
                    'title' => "{$pendingDeliveryCount} Pengiriman Menunggu PGI",
                    'sub' => 'Picking barcode & Post Goods Issue',
                    'btn' => 'Proses',
                    'url' => route('sd.delivery.index'),
                ];
            }

            if ($pendingOpnameCount > 0) {
                $todos[] = [
                    'dot' => 'bg-amber-500',
                    'btnClass' => 'bg-amber-500 hover:bg-amber-600 text-white',
                    'title' => "{$pendingOpnameCount} Stock Opname Perlu Approval",
                    'sub' => 'Persetujuan penyesuaian stok',
                    'btn' => 'Review',
                    'url' => route('mm.opname.index'),
                ];
            }

            if ($arInvoices->isNotEmpty()) {
                $todos[] = [
                    'dot' => 'bg-teal-600',
                    'btnClass' => 'bg-teal-600 hover:bg-teal-700 text-white',
                    'title' => "{$arInvoices->count()} Invoice Belum Lunas",
                    'sub' => 'Total piutang '.\App\Support\ErpFormat::rupiah($totalArOutstanding),
                    'btn' => 'Catat Bayar',
                    'url' => route('sd.billing.index'),
                ];
            }
        @endphp

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Left Panel: Perlu Tindakan --}}
            <div class="{{ $lowStockMaterials->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }} erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Perlu Tindakan</h2>
                    <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full">{{ count($todos) }} Tugas</span>
                </div>

                @if(empty($todos))
                    <div class="p-10 text-center text-sm text-slate-400">
                        Semua tugas selesai — tidak ada item tertunda.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($todos as $todo)
                            <div class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $todo['dot'] }} mt-1.5 shrink-0"></span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $todo['title'] }}</div>
                                        <div class="text-xs text-slate-500 truncate mt-0.5">{{ $todo['sub'] }}</div>
                                    </div>
                                </div>
                                <a href="{{ $todo['url'] }}"
                                   class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-semibold shadow-xs transition shrink-0 {{ $todo['btnClass'] }}">
                                    {{ $todo['btn'] }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Panel: Stok Di Bawah Minimum --}}
            @if($lowStockMaterials->isNotEmpty())
                <div class="lg:col-span-5 erp-card overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Stok Di Bawah Minimum</h2>
                        <span class="text-xs font-semibold text-rose-600 bg-rose-50 px-2.5 py-0.5 rounded-full">! Kritis</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($lowStockMaterials->take(6) as $m)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-900 truncate">{{ $m->name }}</div>
                                    <div class="text-[11.5px] text-slate-500 font-mono mt-0.5">
                                        Stok <span class="text-rose-600 font-semibold">{{ \App\Support\ErpFormat::qty($m->total_available) }}</span>
                                        <span class="text-slate-400">/ Min {{ \App\Support\ErpFormat::qty($m->min_stock) }} {{ $m->base_uom }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('mm.pr.create', ['material_id' => $m->id, 'source_type' => 'LOW_STOCK']) }}"
                                   class="text-xs font-semibold text-blue-600 hover:underline shrink-0">
                                    + PR
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection

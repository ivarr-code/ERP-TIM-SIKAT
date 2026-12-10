@extends('layouts.erp')

@section('title', request('tab') === 'suppliers' ? 'Pemasok' : 'Master Material')

@section('breadcrumb')
    <span>Master Data</span><span>/</span><span>{{ request('tab') === 'suppliers' ? 'Pemasok' : 'Material' }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">
                {{ request('tab') === 'suppliers' ? 'Daftar Pemasok' : 'Master Material' }}
            </h1>
            <x-module-pill module="MM" />
        </div>
        <div class="flex items-center gap-2">
            @if(request('tab') === 'suppliers')
                <button type="button" @click="$dispatch('open-supplier-modal')" class="erp-btn-mm">
                    + Tambah Pemasok
                </button>
            @else
                <button type="button" @click="$dispatch('open-material-modal')" class="erp-btn-mm">
                    + Material Baru
                </button>
            @endif
        </div>
    </div>
@endsection

@section('content')
    <div x-data="{ showCreate: {{ $openCreateModal ? 'true' : 'false' }}, showSupplier: false, hasDual: false }"
         @open-material-modal.window="showCreate = true"
         @open-supplier-modal.window="showSupplier = true"
         class="space-y-5">

        {{-- Compact Tabs --}}
        <div class="flex items-center gap-2 border-b border-slate-200">
            <a href="{{ route('mm.materials.index') }}"
               class="px-4 py-2.5 text-xs font-semibold border-b-2 transition {{ request('tab') !== 'suppliers' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Material ({{ $materials->count() }})
            </a>
            <a href="{{ route('mm.materials.index', ['tab' => 'suppliers']) }}"
               class="px-4 py-2.5 text-xs font-semibold border-b-2 transition {{ request('tab') === 'suppliers' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                Pemasok ({{ $suppliers->count() }})
            </a>
        </div>

        @if(request('tab') === 'suppliers')
            {{-- SUPPLIERS TABLE (MAX 5 COLS) --}}
            <div class="erp-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Kode</th>
                                <th class="text-left">Nama Pemasok</th>
                                <th class="text-left">Kontak</th>
                                <th class="text-left">Alamat</th>
                                <th class="text-right">Lead Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($suppliers as $sup)
                                <tr>
                                    <td class="font-mono text-xs font-semibold text-slate-700">{{ $sup->code }}</td>
                                    <td class="font-medium text-slate-900">{{ $sup->name }}</td>
                                    <td class="text-xs text-slate-600">
                                        <div>{{ $sup->phone }}</div>
                                        <div class="text-slate-400">{{ $sup->email }}</div>
                                    </td>
                                    <td class="text-xs text-slate-500 max-w-xs truncate">{{ $sup->address }}</td>
                                    <td class="text-right font-mono text-xs font-semibold text-slate-700">{{ $sup->lead_time_days }} hari</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            {{-- FILTER BAR --}}
            <form method="GET" action="{{ route('mm.materials.index') }}" class="flex flex-wrap items-center gap-2.5">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode atau nama..."
                       class="erp-input !w-64">
                <select name="type" onchange="this.form.submit()" class="erp-input !w-auto">
                    <option value="">Semua Tipe</option>
                    <option value="RM" @selected(request('type') === 'RM')>Raw Material (RM)</option>
                    <option value="SC" @selected(request('type') === 'SC')>Semi-Component (SC)</option>
                    <option value="FG" @selected(request('type') === 'FG')>Finished Goods (FG)</option>
                </select>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 px-2 cursor-pointer">
                    <input type="checkbox" name="dual_uom" value="1" onchange="this.form.submit()" @checked(request()->boolean('dual_uom')) class="rounded border-slate-300 text-[#0a6ed1]">
                    <span>Dual UOM (Batu)</span>
                </label>
                <button type="submit" class="erp-btn-secondary">Cari</button>
                @if(request()->hasAny(['q','type','dual_uom']))
                    <a href="{{ route('mm.materials.index') }}" class="text-xs text-slate-500 hover:text-slate-800 px-1">Reset</a>
                @endif
            </form>

            {{-- CLEAN 6-COLUMN MATERIAL TABLE --}}
            <div class="erp-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-left">Tipe</th>
                                <th class="text-left">Spesifikasi</th>
                                <th class="text-right">Harga Jual Live <x-help-tip text="Otomatis mengikuti harga emas/perak harian (VK11) + ongkos buat + nilai batu." /></th>
                                <th class="text-right">Stok Total</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($materials as $m)
                                @php $isLow = $m->min_stock > 0 && $m->total_avail < $m->min_stock; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('mm.materials.show', $m) }}" class="font-medium text-slate-900 hover:text-[#0a6ed1]">{{ $m->name }}</a>
                                        <div class="font-mono text-xs text-slate-400">{{ $m->code }}</div>
                                    </td>
                                    <td>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium {{ $m->type === 'FG' ? 'bg-sky-50 text-sky-700' : ($m->type === 'SC' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700') }}">
                                            {{ $m->type }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-slate-600">
                                        @if($m->metal_type)
                                            <span>{{ $m->karatLabel() }}</span>
                                            @if($m->standard_weight_gram > 0) · <span class="font-mono">{{ \App\Support\ErpFormat::qty($m->standard_weight_gram, 2) }}g</span>@endif
                                        @elseif($m->has_dual_uom)
                                            <span class="text-purple-700 font-medium">{{ $m->base_uom }} / {{ $m->alt_uom }}</span>
                                        @else
                                            <span>{{ $m->base_uom }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-mono text-xs font-semibold text-slate-800 tabular-nums">
                                        {{ \App\Support\ErpFormat::rupiah($m->live_price['unit_price']) }}
                                    </td>
                                    <td class="text-right tabular-nums">
                                        <div class="font-mono text-xs font-semibold {{ $isLow ? 'text-rose-600' : 'text-emerald-700' }}">
                                            {{ \App\Support\ErpFormat::qty($m->total_avail) }} {{ $m->base_uom }}
                                        </div>
                                        @if($m->has_dual_uom)
                                            <div class="font-mono text-[11px] text-slate-400">{{ \App\Support\ErpFormat::qty($m->total_alt_avail, 2) }} {{ $m->alt_uom }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('mm.materials.show', $m) }}" class="text-xs font-medium text-[#0a6ed1] hover:underline">Detail →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Tidak ada material ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- MODAL: CREATE MATERIAL --}}
        <div x-show="showCreate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[2px]">
            <div @click.away="showCreate = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white">
                    <h3 class="text-sm font-semibold text-slate-900">Material Baru</h3>
                    <button @click="showCreate = false" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <form action="{{ route('mm.materials.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                            <input type="text" name="code" required placeholder="FG-LNT-750" class="erp-input font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tipe *</label>
                            <select name="type" required class="erp-input">
                                <option value="RM">Raw Material (RM)</option>
                                <option value="SC">Semi-Component (SC)</option>
                                <option value="FG" selected>Finished Goods (FG)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kategori *</label>
                            <input type="text" name="category_code" required placeholder="LNT / CNC" class="erp-input font-mono uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Material *</label>
                        <input type="text" name="name" required placeholder="Liontin Berlian Classic 18K" class="erp-input">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Satuan Dasar *</label>
                            <input type="text" name="base_uom" required value="pcs" class="erp-input">
                        </div>
                        <div class="pb-2">
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                <input type="checkbox" name="has_dual_uom" value="1" x-model="hasDual" class="rounded border-slate-300 text-[#0a6ed1]">
                                <span>Dual UOM (Batu)</span>
                            </label>
                        </div>
                        <div x-show="hasDual">
                            <label class="block text-xs font-medium text-slate-700 mb-1">Satuan Alternatif</label>
                            <input type="text" name="alt_uom" value="karat" class="erp-input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Logam</label>
                            <select name="metal_type" class="erp-input">
                                <option value="">Non-Logam</option>
                                <option value="gold">Emas</option>
                                <option value="silver">Perak</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kadar (0–999)</label>
                            <input type="number" name="purity" min="0" max="999" value="750" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Berat Std (g)</label>
                            <input type="number" step="0.001" name="standard_weight_gram" value="0" class="erp-input font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Ongkos Buat</label>
                            <input type="number" step="1000" name="making_charge" value="0" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nilai Batu</label>
                            <input type="number" step="1000" name="stone_value" value="0" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Std Cost</label>
                            <input type="number" step="1000" name="standard_cost" value="0" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Stok Min.</label>
                            <input type="number" step="0.1" name="min_stock" value="5" class="erp-input font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Catatan</label>
                        <textarea name="description" rows="2" class="erp-input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showCreate = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-mm">Simpan Material</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: CREATE SUPPLIER --}}
        <div x-show="showSupplier" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[2px]">
            <div @click.away="showSupplier = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">Pemasok Baru</h3>
                    <button @click="showSupplier = false" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <form action="{{ route('mm.suppliers.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kode *</label>
                            <input type="text" name="code" required placeholder="SUP-004" class="erp-input font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Lead Time (hari) *</label>
                            <input type="number" name="lead_time_days" required min="1" value="5" class="erp-input font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Perusahaan *</label>
                        <input type="text" name="name" required class="erp-input">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Telepon</label>
                            <input type="text" name="phone" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" class="erp-input">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Alamat</label>
                        <textarea name="address" rows="2" class="erp-input"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showSupplier = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-mm">Simpan Pemasok</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

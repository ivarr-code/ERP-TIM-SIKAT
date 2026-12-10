@extends('layouts.erp')

@section('title', $material->name)

@section('breadcrumb')
    <a href="{{ route('mm.materials.index') }}">Material</a>
    <span>/</span>
    <span class="font-mono">{{ $material->code }}</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900">{{ $material->name }}</h1>
            <x-module-pill module="MM" />
            <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600">{{ $material->code }}</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="$dispatch('open-edit-material')" class="erp-btn-secondary">Ubah Spesifikasi</button>
            <a href="{{ route('mm.pr.create', ['material_id' => $material->id]) }}" class="erp-btn-amber">+ Buat PR</a>
        </div>
    </div>
@endsection

@section('content')
    <div x-data="{ tab: 'batches', editOpen: false }" @open-edit-material.window="editOpen = true" class="space-y-6">
        {{-- Summary Strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="erp-card p-5">
                <div class="text-xs text-slate-500 flex items-center gap-1">
                    Harga Jual Live
                    <x-help-tip :text="$priceBreakdown['formula_text']" />
                </div>
                <div class="mt-2 font-mono text-lg font-bold text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($priceBreakdown['unit_price']) }}</div>
            </div>
            <div class="erp-card p-5">
                <div class="text-xs text-slate-500">Standard Cost</div>
                <div class="mt-2 font-mono text-lg font-bold text-slate-900 tabular-nums">{{ \App\Support\ErpFormat::rupiah($material->standard_cost) }}</div>
            </div>
            <div class="erp-card p-5">
                <div class="text-xs text-slate-500">Kadar &amp; Berat</div>
                <div class="mt-2 text-base font-semibold text-slate-900">
                    {{ $material->karatLabel() }}
                    @if($material->standard_weight_gram > 0) · {{ \App\Support\ErpFormat::qty($material->standard_weight_gram, 3) }}g @endif
                </div>
            </div>
            <div class="erp-card p-5">
                <div class="text-xs text-slate-500">Satuan / Min. Stok</div>
                <div class="mt-2 text-base font-semibold text-slate-900">
                    {{ $material->base_uom }}{{ $material->has_dual_uom ? ' / '.$material->alt_uom : '' }}
                    <span class="text-xs font-normal text-slate-400">(Min {{ \App\Support\ErpFormat::qty($material->min_stock) }})</span>
                </div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="flex items-center gap-2 border-b border-slate-200">
            <button type="button" @click="tab = 'batches'"
                    :class="tab === 'batches' ? 'border-[#0a6ed1] text-[#0a6ed1]' : 'border-transparent text-slate-500'"
                    class="px-4 py-2.5 text-xs font-semibold border-b-2 transition">
                Batch &amp; Barcode ({{ $material->batches->count() }})
            </button>
            <button type="button" @click="tab = 'history'"
                    :class="tab === 'history' ? 'border-[#0a6ed1] text-[#0a6ed1]' : 'border-transparent text-slate-500'"
                    class="px-4 py-2.5 text-xs font-semibold border-b-2 transition">
                Riwayat Mutasi ({{ $material->stockMovements->count() }})
            </button>
        </div>

        {{-- Batches Tab --}}
        <div x-show="tab === 'batches'" class="erp-card divide-y divide-slate-100">
            @forelse($material->batches as $batch)
                <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-sm font-semibold text-slate-900">{{ $batch->serial_number }}</span>
                            <x-status-badge :status="$batch->status" />
                            @if($batch->spk_number)
                                <span class="font-mono text-xs text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md">{{ $batch->spk_number }}</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($batch->stockBalances as $sb)
                                @if($sb->qty_available > 0 || $sb->qty_in_transit > 0)
                                    <span class="text-xs font-mono px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                        <strong>{{ $sb->location->code }}:</strong> {{ \App\Support\ErpFormat::qty($sb->qty_available) }} {{ $material->base_uom }}
                                        @if($material->has_dual_uom && $sb->alt_qty_available !== null)
                                            ({{ \App\Support\ErpFormat::qty($sb->alt_qty_available, 2) }} {{ $material->alt_uom }})
                                        @endif
                                        @if($sb->qty_in_transit > 0)
                                            <span class="text-amber-700"> +{{ \App\Support\ErpFormat::qty($sb->qty_in_transit) }} transit</span>
                                        @endif
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="p-2 rounded-lg border border-slate-200 bg-white">
                            {!! $barcodes[$batch->id] ?? '' !!}
                        </div>
                        <a href="{{ route('pdf.barcode.batch', $batch) }}" target="_blank" class="erp-btn-pdf text-xs">
                            Label PDF
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-xs text-slate-400">Belum ada batch tercatat.</div>
            @endforelse
        </div>

        {{-- Movements Tab --}}
        <div x-show="tab === 'history'" x-cloak class="erp-card overflow-hidden">
            <table class="w-full erp-table">
                <thead>
                    <tr>
                        <th class="text-left">Dokumen</th>
                        <th class="text-left">Tanggal</th>
                        <th class="text-left">Jenis</th>
                        <th class="text-left">Rute</th>
                        <th class="text-right">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($material->stockMovements as $mov)
                        <tr>
                            <td class="font-mono text-xs font-medium text-slate-800">{{ $mov->movement_number }}</td>
                            <td class="text-xs text-slate-500">{{ $mov->created_at->format('d M Y, H:i') }}</td>
                            <td class="text-xs text-slate-700">{{ $mov->sapMovementCode() }}</td>
                            <td class="font-mono text-xs text-slate-500">{{ $mov->fromLocation?->code ?? 'EXT' }} → {{ $mov->toLocation?->code ?? 'EXT' }}</td>
                            <td class="text-right font-mono text-xs font-semibold tabular-nums">
                                {{ \App\Support\ErpFormat::qty($mov->qty_base) }} {{ $material->base_uom }}
                                @if($mov->qty_alt !== null)
                                    <span class="text-slate-400">({{ \App\Support\ErpFormat::qty($mov->qty_alt, 2) }} {{ $material->alt_uom }})</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-8 text-xs text-slate-400">Belum ada mutasi stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Edit Slide-Over Modal --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex justify-end bg-slate-900/40 backdrop-blur-[1px]">
            <div @click.away="editOpen = false" class="bg-white w-full max-w-md h-full shadow-2xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">Ubah Material</h3>
                    <button @click="editOpen = false" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <form action="{{ route('mm.materials.update', $material) }}" method="POST" class="flex-1 overflow-y-auto p-6 space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Nama Material</label>
                        <input type="text" name="name" value="{{ $material->name }}" required class="erp-input">
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kategori</label>
                            <input type="text" name="category_code" value="{{ $material->category_code }}" required class="erp-input font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Base UOM</label>
                            <input type="text" name="base_uom" value="{{ $material->base_uom }}" required class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Alt UOM</label>
                            <input type="text" name="alt_uom" value="{{ $material->alt_uom }}" class="erp-input">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="has_dual_uom" value="1" @checked($material->has_dual_uom) class="rounded border-slate-300 text-[#0a6ed1]">
                        <span>Aktifkan Dual UOM (Batu)</span>
                    </label>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Logam</label>
                            <select name="metal_type" class="erp-input">
                                <option value="">Non-Logam</option>
                                <option value="gold" @selected($material->metal_type === 'gold')>Emas</option>
                                <option value="silver" @selected($material->metal_type === 'silver')>Perak</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kadar</label>
                            <input type="number" name="purity" value="{{ $material->purity }}" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Berat (g)</label>
                            <input type="number" step="0.001" name="standard_weight_gram" value="{{ $material->standard_weight_gram }}" class="erp-input font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Ongkos Buat</label>
                            <input type="number" name="making_charge" value="{{ $material->making_charge }}" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nilai Batu</label>
                            <input type="number" name="stone_value" value="{{ $material->stone_value }}" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Std Cost</label>
                            <input type="number" name="standard_cost" value="{{ $material->standard_cost }}" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Stok Min.</label>
                            <input type="number" step="0.001" name="min_stock" value="{{ $material->min_stock }}" class="erp-input font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Catatan</label>
                        <textarea name="description" rows="2" class="erp-input">{{ $material->description }}</textarea>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="editOpen = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-mm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

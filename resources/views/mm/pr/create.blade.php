@extends('layouts.erp')

@section('title', 'Buat PR Baru')

@section('breadcrumb')
    <a href="{{ route('mm.pr.index') }}">Permintaan (PR)</a>
    <span>/</span>
    <span>Buat Baru</span>
@endsection

@section('page-header')
    <div class="flex items-center gap-2.5">
        <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Buat Permintaan Pembelian</h1>
        <x-module-pill module="MM" />
    </div>
@endsection

@section('content')
    @php
        $matJson = $materials->map(fn($m) => [
            'id' => $m->id, 'code' => $m->code, 'name' => $m->name,
            'base_uom' => $m->base_uom, 'alt_uom' => $m->alt_uom,
            'has_dual_uom' => $m->has_dual_uom, 'standard_cost' => (float) $m->standard_cost,
        ])->values();
    @endphp

    <form action="{{ route('mm.pr.store') }}" method="POST"
          x-data="prForm(@js($matJson), {{ $prefillMaterialId ?? 'null' }})"
          class="space-y-6">
        @csrf

        <div class="erp-card p-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi Tujuan *</label>
                <select name="request_location_id" required class="erp-input">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($loc->code === 'WH-PUSAT')>{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Jenis Permintaan *</label>
                <select name="source_type" required class="erp-input">
                    <option value="MANUAL" @selected($prefillSource === 'MANUAL')>Manual</option>
                    <option value="LOW_STOCK" @selected($prefillSource === 'LOW_STOCK')>Stok Minimum</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Alasan singkat (opsional)" class="erp-input">
            </div>
        </div>

        <div class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Item</h2>
                <button type="button" @click="addRow()" class="erp-btn-secondary !py-1.5 !px-3 text-xs">+ Tambah Baris</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">Material</th>
                            <th class="text-right w-28">Qty</th>
                            <th class="text-right w-28">Karat <x-help-tip text="Diisi khusus material batu dengan Dual UOM (butir & karat)." /></th>
                            <th class="text-right w-40">Est. Harga</th>
                            <th class="text-left w-36">Tgl Butuh</th>
                            <th class="text-right w-36">Subtotal</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td>
                                    <select :name="`items[${idx}][material_id]`" x-model="row.material_id" @change="onMaterialChange(row)" required class="erp-input text-xs">
                                        <option value="">Pilih material...</option>
                                        <template x-for="m in materials" :key="m.id">
                                            <option :value="m.id" x-text="`${m.code} — ${m.name}`"></option>
                                        </template>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" step="0.001" min="0.001" :name="`items[${idx}][qty_requested]`" x-model.number="row.qty" required class="erp-input text-right font-mono">
                                    <div class="text-[10.5px] text-slate-400 text-right mt-0.5" x-text="row.base_uom"></div>
                                </td>
                                <td>
                                    <template x-if="row.has_dual_uom">
                                        <input type="number" step="0.01" min="0" :name="`items[${idx}][alt_qty_requested]`" x-model.number="row.alt_qty" placeholder="karat" class="erp-input text-right font-mono">
                                    </template>
                                    <template x-if="!row.has_dual_uom">
                                        <div class="text-center text-slate-300">-</div>
                                    </template>
                                </td>
                                <td>
                                    <input type="number" step="100" min="0" :name="`items[${idx}][estimated_price]`" x-model.number="row.price" required class="erp-input text-right font-mono">
                                </td>
                                <td>
                                    <input type="date" :name="`items[${idx}][required_date]`" x-model="row.required_date" class="erp-input text-xs font-mono">
                                </td>
                                <td class="text-right font-mono text-xs font-semibold tabular-nums" x-text="formatRp((row.qty || 0) * (row.price || 0))"></td>
                                <td class="text-center">
                                    <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-slate-400 hover:text-rose-600">✕</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-4">
                <div class="text-sm font-semibold text-slate-700">
                    Total Estimasi: <span class="font-mono text-slate-900 ml-1" x-text="formatRp(grandTotal())"></span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('mm.pr.index') }}" class="erp-btn-secondary">Batal</a>
                    <button type="submit" name="submit_action" value="draft" class="erp-btn-secondary">Simpan Draft</button>
                    <button type="submit" name="submit_action" value="submit" class="erp-btn-amber">Ajukan Persetujuan</button>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        function prForm(materials, prefillId) {
            const defaultDate = "{{ now()->addDays(7)->toDateString() }}";
            const makeRow = (matId = '') => {
                const m = materials.find(x => String(x.id) === String(matId));
                return {
                    material_id: m ? m.id : '',
                    qty: m ? (m.base_uom === 'gram' ? 100 : 10) : 1,
                    alt_qty: m && m.has_dual_uom ? 3.2 : '',
                    price: m ? m.standard_cost : 0,
                    base_uom: m ? m.base_uom : '',
                    alt_uom: m ? m.alt_uom : '',
                    has_dual_uom: m ? m.has_dual_uom : false,
                    required_date: defaultDate,
                };
            };
            return {
                materials,
                rows: [makeRow(prefillId || '')],
                addRow() { this.rows.push(makeRow()); },
                removeRow(i) { this.rows.splice(i, 1); },
                onMaterialChange(row) {
                    const m = this.materials.find(x => String(x.id) === String(row.material_id));
                    if (m) {
                        row.price = m.standard_cost;
                        row.base_uom = m.base_uom;
                        row.alt_uom = m.alt_uom || '';
                        row.has_dual_uom = Boolean(m.has_dual_uom);
                    }
                },
                grandTotal() { return this.rows.reduce((sum, r) => sum + ((r.qty || 0) * (r.price || 0)), 0); },
                formatRp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); }
            }
        }
    </script>
    @endpush
@endsection

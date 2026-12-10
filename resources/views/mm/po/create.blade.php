@extends('layouts.erp')

@section('title', 'Buat PO Baru')

@section('breadcrumb')
    <a href="{{ route('mm.po.index') }}">Pesanan (PO)</a>
    <span>/</span>
    <span>Buat Baru</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Buat Purchase Order</h1>
            <x-module-pill module="MM" />
        </div>
        <a href="{{ route('mm.sto.create') }}" class="erp-btn-secondary">Pindah Stok (STO) →</a>
    </div>
@endsection

@section('content')
    @php
        $matJson = $materials->map(fn($m) => [
            'id' => $m->id, 'code' => $m->code, 'name' => $m->name,
            'base_uom' => $m->base_uom, 'alt_uom' => $m->alt_uom,
            'has_dual_uom' => $m->has_dual_uom, 'standard_cost' => (float)$m->standard_cost
        ])->values();
        $supJson = $suppliers->map(fn($s) => ['id' => $s->id, 'lead_time_days' => $s->lead_time_days])->values();
        $prItemsJson = $selectedPr ? $selectedPr->items->map(fn($i) => [
            'material_id' => $i->material_id,
            'qty' => (float) $i->qty_requested,
            'alt_qty' => $i->alt_qty_requested !== null ? (float) $i->alt_qty_requested : '',
            'price' => (float) ($i->estimated_price ?: $i->material->standard_cost),
            'base_uom' => $i->material->base_uom,
            'alt_uom' => $i->material->alt_uom ?? '',
            'has_dual_uom' => (bool) $i->material->has_dual_uom,
        ])->values() : null;
    @endphp

    <div class="space-y-5">
        @if($releasedPrs->isNotEmpty())
            <div class="px-4 py-3 rounded-xl bg-white border border-slate-200 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-500 font-medium">Ambil dari PR:</span>
                @foreach($releasedPrs as $rpr)
                    <a href="{{ route('mm.po.create', ['pr_id' => $rpr->id]) }}"
                       class="font-mono font-semibold px-2.5 py-1 rounded-lg border transition {{ $selectedPr?->id === $rpr->id ? 'bg-[#0a6ed1] text-white border-[#0a6ed1]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-slate-300' }}">
                        {{ $rpr->pr_number }}
                    </a>
                @endforeach
                @if($selectedPr)
                    <a href="{{ route('mm.po.create') }}" class="text-slate-400 hover:text-slate-700 ml-1">Lepas</a>
                @endif
            </div>
        @endif

        <form action="{{ route('mm.po.store') }}" method="POST"
              x-data="poForm(@js($matJson), @js($supJson), @js($prItemsJson))"
              class="space-y-6">
            @csrf
            @if($selectedPr)
                <input type="hidden" name="pr_id" value="{{ $selectedPr->id }}">
            @endif

            <div class="erp-card p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Pemasok *</label>
                    <select name="supplier_id" x-model="supplierId" @change="updateDueDate()" required class="erp-input">
                        <option value="">Pilih pemasok...</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->lead_time_days }}h)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi Terima *</label>
                    <select name="destination_location_id" required class="erp-input">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(($selectedPr?->request_location_id ?? null) === $loc->id || (! $selectedPr && $loc->code === 'WH-PUSAT'))>
                                {{ $loc->code }} — {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Tanggal Order *</label>
                    <input type="date" name="order_date" x-model="orderDate" @change="updateDueDate()" required class="erp-input font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Jatuh Tempo *</label>
                    <input type="date" name="due_date" x-model="dueDate" required class="erp-input font-mono">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                    <input type="text" name="notes" value="{{ $selectedPr ? "Dari {$selectedPr->pr_number}" : old('notes') }}" placeholder="Catatan pengiriman (opsional)" class="erp-input">
                </div>
            </div>

            <div class="erp-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Item Pesanan</h2>
                    <button type="button" @click="addRow()" class="erp-btn-secondary !py-1.5 !px-3 text-xs">+ Tambah Item</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full erp-table">
                        <thead>
                            <tr>
                                <th class="text-left">Material</th>
                                <th class="text-right w-28">Qty</th>
                                <th class="text-right w-28">Karat</th>
                                <th class="text-right w-44">Harga Satuan</th>
                                <th class="text-right w-40">Subtotal</th>
                                <th class="w-10"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td>
                                        <select :name="`items[${idx}][material_id]`" x-model="row.material_id" @change="onMatChange(row)" required class="erp-input text-xs">
                                            <option value="">Pilih material...</option>
                                            <template x-for="m in materials" :key="m.id">
                                                <option :value="m.id" x-text="`${m.code} — ${m.name}`"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" min="0.001" :name="`items[${idx}][qty_ordered]`" x-model.number="row.qty" required class="erp-input text-right font-mono">
                                        <div class="text-[10.5px] text-slate-400 text-right mt-0.5" x-text="row.base_uom"></div>
                                    </td>
                                    <td>
                                        <template x-if="row.has_dual_uom">
                                            <input type="number" step="0.01" min="0" :name="`items[${idx}][alt_qty_ordered]`" x-model.number="row.alt_qty" placeholder="karat" class="erp-input text-right font-mono">
                                        </template>
                                        <template x-if="!row.has_dual_uom">
                                            <div class="text-center text-slate-300">-</div>
                                        </template>
                                    </td>
                                    <td>
                                        <input type="number" step="100" min="0" :name="`items[${idx}][unit_price]`" x-model.number="row.price" required class="erp-input text-right font-mono">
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
                        Total PO: <span class="font-mono text-slate-900 ml-1" x-text="formatRp(grandTotal())"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('mm.po.index') }}" class="erp-btn-secondary">Batal</a>
                        <button type="submit" class="erp-btn-mm">Terbitkan PO</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        function poForm(materials, suppliers, initialRows) {
            const today = "{{ now()->toDateString() }}";
            const defaultDue = "{{ now()->addDays(5)->toDateString() }}";
            const blank = () => ({ material_id: '', qty: 1, alt_qty: '', price: 0, base_uom: '', alt_uom: '', has_dual_uom: false });
            return {
                materials, suppliers,
                supplierId: '', orderDate: today, dueDate: defaultDue,
                rows: initialRows && initialRows.length ? initialRows : [blank()],
                addRow() { this.rows.push(blank()); },
                removeRow(i) { this.rows.splice(i, 1); },
                onMatChange(row) {
                    const m = this.materials.find(x => String(x.id) === String(row.material_id));
                    if (m) {
                        row.price = m.standard_cost; row.base_uom = m.base_uom;
                        row.alt_uom = m.alt_uom || ''; row.has_dual_uom = Boolean(m.has_dual_uom);
                    }
                },
                updateDueDate() {
                    const s = this.suppliers.find(x => String(x.id) === String(this.supplierId));
                    if (s && this.orderDate) {
                        const d = new Date(this.orderDate + 'T00:00:00');
                        d.setDate(d.getDate() + Number(s.lead_time_days || 5));
                        this.dueDate = d.toISOString().slice(0, 10);
                    }
                },
                grandTotal() { return this.rows.reduce((s, r) => s + ((r.qty || 0) * (r.price || 0)), 0); },
                formatRp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); }
            }
        }
    </script>
    @endpush
@endsection

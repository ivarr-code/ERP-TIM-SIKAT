@extends('layouts.erp')

@section('title', 'Pindah Stok Baru')

@section('breadcrumb')
    <a href="{{ route('mm.sto.index') }}">Pindah Stok (STO)</a>
    <span>/</span>
    <span>Buat Baru</span>
@endsection

@section('page-header')
    <div class="flex items-center gap-2.5">
        <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Buat Pindah Stok (STO)</h1>
        <x-module-pill module="MM" />
    </div>
@endsection

@section('content')
    <form action="{{ route('mm.sto.store') }}" method="POST"
          x-data="stoForm(@js($stockMap), '{{ $locations->firstWhere('code','WH-PUSAT')?->id }}', '{{ $locations->firstWhere('code','CBG-BDG')?->id }}')"
          class="space-y-6">
        @csrf
        <div class="erp-card p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi Asal *</label>
                <select name="from_location_id" x-model="fromLoc" @change="resetRows()" required class="erp-input">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi Tujuan *</label>
                <select name="to_location_id" x-model="toLoc" required class="erp-input">
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Tanggal *</label>
                <input type="date" name="order_date" value="{{ now()->toDateString() }}" required class="erp-input font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Estimasi Tiba</label>
                <input type="date" name="expected_date" value="{{ now()->addDays(2)->toDateString() }}" class="erp-input font-mono">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                <input type="text" name="notes" placeholder="Catatan pengiriman (opsional)" class="erp-input">
            </div>
        </div>

        <div class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Pilih Stok &amp; Batch</h2>
                <button type="button" @click="addRow()" class="erp-btn-secondary !py-1.5 !px-3 text-xs">+ Tambah Baris</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">Batch Tersedia</th>
                            <th class="text-right w-32">Tersedia</th>
                            <th class="text-right w-32">Qty Kirim</th>
                            <th class="text-right w-28">Karat</th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td>
                                    <select x-model="row.key" @change="pickStock(row)" required class="erp-input text-xs font-mono">
                                        <option value="">Pilih batch...</option>
                                        <template x-for="sb in availableStock()" :key="`${sb.material_id}-${sb.batch_id}`">
                                            <option :value="`${sb.material_id}-${sb.batch_id}`"
                                                    x-text="`${sb.serial_number} · ${sb.material_name} (${sb.qty_available} ${sb.base_uom})`"></option>
                                        </template>
                                    </select>
                                    <input type="hidden" :name="`items[${idx}][material_id]`" :value="row.material_id">
                                    <input type="hidden" :name="`items[${idx}][batch_id]`" :value="row.batch_id">
                                </td>
                                <td class="text-right font-mono text-xs font-semibold text-emerald-700" x-text="row.avail ? `${row.avail} ${row.base_uom}` : '-'"></td>
                                <td>
                                    <input type="number" step="0.001" min="0.001" :max="row.avail || 999999" :name="`items[${idx}][qty_requested]`" x-model.number="row.qty" required class="erp-input text-right font-mono">
                                </td>
                                <td>
                                    <template x-if="row.has_dual_uom">
                                        <input type="number" step="0.01" min="0" :name="`items[${idx}][alt_qty_requested]`" x-model.number="row.alt_qty" placeholder="karat" class="erp-input text-right font-mono">
                                    </template>
                                    <template x-if="!row.has_dual_uom">
                                        <div class="text-center text-slate-300">-</div>
                                    </template>
                                </td>
                                <td class="text-center">
                                    <button type="button" @click="rows.splice(idx, 1)" x-show="rows.length > 1" class="text-slate-400 hover:text-rose-600">✕</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('mm.sto.index') }}" class="erp-btn-secondary">Batal</a>
                <button type="submit" class="erp-btn-mm">Buat STO</button>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        function stoForm(stockMap, defaultFrom, defaultTo) {
            const blank = () => ({ key: '', material_id: '', batch_id: '', avail: 0, base_uom: '', has_dual_uom: false, qty: 1, alt_qty: '' });
            return {
                stockMap, fromLoc: defaultFrom, toLoc: defaultTo, rows: [blank()],
                availableStock() { return this.stockMap.filter(s => String(s.location_id) === String(this.fromLoc)); },
                resetRows() { this.rows = [blank()]; },
                addRow() { this.rows.push(blank()); },
                pickStock(row) {
                    const sb = this.availableStock().find(s => `${s.material_id}-${s.batch_id}` === row.key);
                    if (sb) {
                        row.material_id = sb.material_id; row.batch_id = sb.batch_id;
                        row.avail = sb.qty_available; row.base_uom = sb.base_uom;
                        row.has_dual_uom = Boolean(sb.has_dual_uom); row.qty = Math.min(1, sb.qty_available);
                    }
                }
            }
        }
    </script>
    @endpush
@endsection

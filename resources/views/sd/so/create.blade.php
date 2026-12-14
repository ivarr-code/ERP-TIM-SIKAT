@extends('layouts.erp')

@section('title', 'Kasir / Sales Order Baru')

@section('breadcrumb')
    <a href="{{ route('sd.so.index') }}">Sales Order</a>
    <span>/</span>
    <span>Kasir / POS</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Kasir &amp; Sales Order</h1>
            <x-module-pill module="SD" />
            <x-help-tip text="Scan barcode atau pilih item. Sistem otomatis mengecek ketersediaan stok (ATP) & menghitung harga emas/perak harian (Au: Rp {{ number_format($metalPrices['gold']->price_per_gram ?? 0, 0, ',', '.') }}/g, Ag: Rp {{ number_format($metalPrices['silver']->price_per_gram ?? 0, 0, ',', '.') }}/g)." />
        </div>
    </div>
@endsection

@section('content')
    @php
        $locChannelMap = $locations->mapWithKeys(fn($l) => [$l->id => $l->defaultChannel()]);
    @endphp

    <form action="{{ route('sd.so.store') }}" method="POST"
          x-data="va01App({{ $defaultLocation->id }}, '{{ $defaultLocation->defaultChannel() }}', @js($locChannelMap))"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        {{-- LEFT COLUMN (65% -> 8/12): BARCODE SCAN + CART TABLE --}}
        <div class="lg:col-span-8 space-y-5">
            {{-- Scan & Add Bar --}}
            <div class="erp-card p-5 space-y-3">
                <div class="flex flex-wrap gap-2">
                    <input type="text" x-model="scanCode" @keydown.enter.prevent="scanBarcode(scanCode)"
                           placeholder="Scan barcode perhiasan lalu Enter..."
                           class="erp-input font-mono flex-1 min-w-[200px]">
                    <button type="button" @click="scanBarcode(scanCode)" class="erp-btn-primary">Scan</button>
                    <button type="button"
                            @click="window.openBarcodeSimulator({ mode: 'available', locationId: locationId, title: 'Pilih dari Simulasi Scan', onSelect: (code) => scanBarcode(code) })"
                            class="erp-btn-secondary">Simulasi Scan</button>
                    <button type="button"
                            @click="window.openCameraScanner({ onScan: (code) => scanBarcode(code) })"
                            class="erp-btn-secondary">Kamera</button>
                </div>

                <div class="flex gap-2 pt-2 border-t border-slate-100">
                    <select x-model="manualMatId" class="erp-input text-xs flex-1">
                        <option value="">Atau pilih item manual...</option>
                        @foreach($materials as $m)
                            <option value="{{ $m->id }}">[{{ $m->type }}] {{ $m->code }} — {{ $m->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="addManualMaterial()" class="erp-btn-secondary shrink-0">+ Tambah</button>
                </div>

                <div x-show="scanFeedback" x-cloak class="text-xs font-medium px-3 py-2 rounded-lg"
                     :class="scanError ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                     x-text="scanFeedback"></div>
            </div>

            {{-- Clean Item Cart Table --}}
            <div class="erp-card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Keranjang Item (<span x-text="items.length"></span>)</h2>
                </div>

                <template x-if="items.length === 0">
                    <div class="p-12 text-center text-xs text-slate-400">
                        Belum ada item. Scan barcode atau pilih item di atas.
                    </div>
                </template>

                <div x-show="items.length > 0" class="divide-y divide-slate-100">
                    <template x-for="(item, idx) in items" :key="item.uid">
                        <div class="p-5 space-y-3">
                            <input type="hidden" :name="`items[${idx}][material_id]`" :value="item.material_id">
                            <input type="hidden" :name="`items[${idx}][batch_id]`" :value="item.batch_id || ''">

                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-[200px] flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900" x-text="item.material_name"></span>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10.5px] font-medium"
                                              :class="itemShortage(item) > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'"
                                              x-text="itemShortage(item) > 0 ? `Kurang ${itemShortage(item)} ${item.base_uom}` : `Tersedia (${item.availability?.local_available ?? 0})`"></span>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                        <span class="font-mono" x-text="item.material_code"></span>
                                        <span>·</span>
                                        <select x-model="item.batch_id" class="border border-slate-200 rounded-md px-2 py-0.5 text-[11px] font-mono text-slate-700 bg-slate-50">
                                            <option value="">Batch saat picking</option>
                                            <template x-for="b in (item.availability?.local_batches || [])" :key="b.batch_id">
                                                <option :value="b.batch_id" x-text="`${b.serial_number} (${b.qty_available})`"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>

                                <div class="flex items-end gap-2.5">
                                    <div class="w-20" x-show="item.pricing?.is_metal_formula">
                                        <label class="block text-[10.5px] text-slate-400 mb-1">Berat (g)</label>
                                        <input type="number" step="0.001" min="0.001" :name="`items[${idx}][weight_gram]`"
                                               x-model.number="item.weight_gram" @input="recalcItemPriceLocal(item)"
                                               class="erp-input !py-1.5 font-mono text-right text-xs">
                                    </div>
                                    <div class="w-20">
                                        <label class="block text-[10.5px] text-slate-400 mb-1" x-text="`Qty`"></label>
                                        <input type="number" step="0.001" min="0.001" :name="`items[${idx}][qty]`"
                                               x-model.number="item.qty" required
                                               class="erp-input !py-1.5 font-mono text-right text-xs font-semibold">
                                    </div>
                                    <div class="w-20" x-show="item.has_dual_uom">
                                        <label class="block text-[10.5px] text-slate-400 mb-1">Karat</label>
                                        <input type="number" step="0.01" min="0" :name="`items[${idx}][alt_qty]`"
                                               x-model.number="item.alt_qty"
                                               class="erp-input !py-1.5 font-mono text-right text-xs">
                                    </div>
                                    <div class="text-right min-w-[110px]">
                                        <div class="font-mono text-[11px] text-slate-400" x-text="formatRp(item.pricing?.unit_price || 0)"></div>
                                        <div class="font-mono text-sm font-bold text-slate-900 tabular-nums" x-text="formatRp((item.qty || 0) * (item.pricing?.unit_price || 0))"></div>
                                    </div>
                                    <button type="button" @click="items.splice(idx, 1)" class="p-1 text-slate-300 hover:text-rose-600">✕</button>
                                </div>
                            </div>

                            {{-- Compact ATP Other Locations & Incoming PO (only rendered when relevant) --}}
                            <div x-show="itemShortage(item) > 0 || (item.availability?.other_locations?.length > 0) || (item.availability?.incoming_pos?.length > 0)"
                                 class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-500 pt-2 border-t border-slate-100">
                                <template x-if="item.availability?.other_locations?.length">
                                    <span>
                                        Lokasi lain:
                                        <template x-for="ol in item.availability.other_locations" :key="ol.location_id">
                                            <span class="font-mono ml-1 text-slate-700" x-text="`${ol.code} (${ol.qty_available})`"></span>
                                        </template>
                                    </span>
                                </template>
                                <template x-if="item.availability?.incoming_pos?.length">
                                    <span>
                                        PO Masuk:
                                        <template x-for="po in item.availability.incoming_pos" :key="po.po_id">
                                            <span class="font-mono ml-1 text-emerald-700" x-text="`${po.po_number} +${po.qty_incoming} (${po.due_date})`"></span>
                                        </template>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN (35% -> 4/12): STICKY SUMMARY CARD --}}
        <div class="lg:col-span-4 lg:sticky lg:top-20 space-y-4">
            <div class="erp-card border-t-4 border-t-blue-600 p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Ringkasan Order</h2>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium"
                          :class="items.length === 0 ? 'bg-slate-100 text-slate-500' : (hasAnyShortage() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700')"
                          x-text="items.length === 0 ? 'Kosong' : (hasAnyShortage() ? 'Stok Kurang' : 'Stok Tersedia')"></span>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Pelanggan *</label>
                        <select name="customer_id" required class="erp-input text-xs">
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->paymentTermLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Lokasi Penjualan *</label>
                        <select name="sales_location_id" x-model="locationId" @change="onLocationChange()" required class="erp-input text-xs">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Channel *</label>
                            <select name="channel" x-model="channel" required class="erp-input text-xs">
                                <option value="STORE">Toko</option>
                                <option value="BRANCH">Cabang</option>
                                <option value="EVENT">Pameran</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal *</label>
                            <input type="date" name="order_date" value="{{ now()->toDateString() }}" required class="erp-input font-mono text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="notes" placeholder="Opsional" class="erp-input text-xs">
                    </div>
                </div>

                {{-- Concise Price Breakdown --}}
                <div class="pt-4 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-500">
                        <span>Nilai Logam</span>
                        <span class="font-mono tabular-nums" x-text="formatRp(sumField('metal_value'))"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Ongkos Buat</span>
                        <span class="font-mono tabular-nums" x-text="formatRp(sumField('making_charge'))"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Nilai Batu / Non-Logam</span>
                        <span class="font-mono tabular-nums" x-text="formatRp(sumField('stone_value'))"></span>
                    </div>
                    <div class="flex justify-between items-baseline pt-3 border-t border-slate-100">
                        <span class="text-sm font-semibold text-slate-900">Total</span>
                        <span class="font-display font-mono text-xl font-bold text-blue-600 tabular-nums" x-text="formatRp(grandTotal())"></span>
                    </div>
                </div>

                {{-- Shortage Action Options (Shown ONLY when shortage detected) --}}
                <div x-show="hasAnyShortage()" x-cloak class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-2 text-xs text-amber-900">
                    <label class="flex items-start gap-2 cursor-pointer font-medium">
                        <input type="checkbox" name="auto_create_pr" value="1" x-model="autoCreatePr" @change="if(autoCreatePr) allowBackorder = true" class="mt-0.5 rounded border-amber-400 text-[#0a6ed1]">
                        <span>Buat PR Otomatis ke MM (Backorder)</span>
                    </label>
                    <label class="flex items-start gap-2 cursor-pointer text-amber-800">
                        <input type="checkbox" name="allow_backorder" value="1" x-model="allowBackorder" class="mt-0.5 rounded border-amber-400 text-[#0a6ed1]">
                        <span>Simpan sebagai Backorder saja</span>
                    </label>
                </div>

                <button type="submit"
                        :disabled="items.length === 0 || (hasAnyShortage() && !allowBackorder && !autoCreatePr)"
                        :class="(items.length === 0 || (hasAnyShortage() && !allowBackorder && !autoCreatePr)) ? 'opacity-50 cursor-not-allowed' : ''"
                        class="erp-btn-primary w-full !py-3 text-sm">
                    <span x-text="hasAnyShortage() && autoCreatePr ? 'Buat SO + PR Otomatis' : 'Buat Sales Order'"></span>
                </button>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        function va01App(defaultLocId, defaultChannel, locChannelMap) {
            return {
                locationId: defaultLocId, channel: defaultChannel, locChannelMap,
                scanCode: '', manualMatId: '', scanFeedback: '', scanError: false,
                items: [], allowBackorder: false, autoCreatePr: false, uidCounter: 1,
                busyScan: false, busyAdd: false, locTimer: null,

                recalcItemPriceLocal(item) {
                    if (!item || !item.pricing || !item.pricing.is_metal_formula) return;
                    const w = Math.max(0, Number(item.weight_gram || 0));
                    const purity = Number(item.pricing.purity || 0);
                    const daily = Number(item.pricing.daily_metal_price || 0);
                    const making = Number(item.pricing.making_charge || 0);
                    const stone = Number(item.pricing.stone_value || 0);
                    const metalVal = Math.round(w * (purity / 1000) * daily * 100) / 100;
                    item.pricing.weight_gram = w;
                    item.pricing.metal_value = metalVal;
                    item.pricing.unit_price = Math.round((metalVal + making + stone) * 100) / 100;
                },
                onLocationChange() {
                    if (this.locChannelMap[this.locationId]) this.channel = this.locChannelMap[this.locationId];
                    clearTimeout(this.locTimer);
                    this.locTimer = setTimeout(() => {
                        this.items.forEach(item => { item.batch_id = ''; this.refreshItem(item); });
                    }, 300);
                },
                async scanBarcode(code) {
                    const clean = (code || '').trim();
                    if (!clean || this.busyScan) return;
                    this.busyScan = true;
                    this.scanFeedback = 'Membaca barcode...'; this.scanError = false;
                    try {
                        const res = await fetch(`{{ route('api.barcodes.lookup') }}?code=${encodeURIComponent(clean)}&location_id=${this.locationId}`);
                        const data = await res.json();
                        if (!res.ok || !data.found) {
                            this.scanError = true;
                            this.scanFeedback = data.message || `Barcode '${clean}' tidak ditemukan.`;
                            return;
                        }
                        const batch = data.batch, mat = data.material;
                        const existing = this.items.find(i => i.material_id === mat.id && String(i.batch_id || '') === String(batch ? batch.id : ''));
                        if (existing) {
                            existing.qty = Number(existing.qty) + 1;
                            this.scanFeedback = `Qty +1: ${mat.name}`;
                        } else {
                            this.items.push({
                                uid: this.uidCounter++, material_id: mat.id, material_code: mat.code, material_name: mat.name,
                                base_uom: mat.base_uom, alt_uom: mat.alt_uom || '', has_dual_uom: Boolean(mat.has_dual_uom),
                                batch_id: batch && data.local_balance && data.local_balance.qty_available > 0 ? batch.id : '',
                                qty: 1, alt_qty: mat.has_dual_uom ? 0.32 : '',
                                weight_gram: data.pricing.weight_gram, pricing: data.pricing, availability: data.availability,
                            });
                            this.scanFeedback = `Ditambahkan: ${mat.name}`;
                        }
                        this.scanCode = '';
                    } catch (e) {
                        this.scanError = true; this.scanFeedback = 'Gagal membaca barcode.';
                    } finally {
                        this.busyScan = false;
                    }
                },
                async addManualMaterial() {
                    if (!this.manualMatId || this.busyAdd) return;
                    this.busyAdd = true;
                    try {
                        const res = await fetch(`{{ route('api.availability-check') }}?material_id=${this.manualMatId}&location_id=${this.locationId}`);
                        if (!res.ok) return;
                        const data = await res.json();
                        const mat = data.material;
                        const firstBatch = data.availability.local_batches && data.availability.local_batches[0];
                        this.items.push({
                            uid: this.uidCounter++, material_id: mat.id, material_code: mat.code, material_name: mat.name,
                            base_uom: mat.base_uom, alt_uom: mat.alt_uom || '', has_dual_uom: Boolean(mat.has_dual_uom),
                            batch_id: firstBatch ? firstBatch.batch_id : '',
                            qty: 1, alt_qty: mat.has_dual_uom ? 0.32 : '',
                            weight_gram: data.pricing.weight_gram, pricing: data.pricing, availability: data.availability,
                        });
                        this.manualMatId = '';
                    } finally {
                        this.busyAdd = false;
                    }
                },
                async refreshItem(item) {
                    const params = new URLSearchParams({ material_id: item.material_id, location_id: this.locationId });
                    if (item.weight_gram > 0) params.set('weight_gram', item.weight_gram);
                    if (item.batch_id) params.set('batch_id', item.batch_id);
                    const res = await fetch(`{{ route('api.availability-check') }}?${params.toString()}`);
                    if (res.ok) {
                        const data = await res.json();
                        item.availability = data.availability; item.pricing = data.pricing;
                    }
                },
                itemShortage(item) {
                    const avail = Number(item.availability?.local_available ?? 0);
                    const prev = this.items.filter(x => x.material_id === item.material_id && x.uid < item.uid).reduce((s, x) => s + Number(x.qty || 0), 0);
                    return Math.max(0, Number(((Number(item.qty || 0)) - Math.max(0, avail - prev)).toFixed(3)));
                },
                hasAnyShortage() { return this.items.some(i => this.itemShortage(i) > 0); },
                sumField(field) { return this.items.reduce((s, i) => s + (Number(i.qty || 0) * Number(i.pricing?.[field] || 0)), 0); },
                grandTotal() { return this.items.reduce((s, i) => s + (Number(i.qty || 0) * Number(i.pricing?.unit_price || 0)), 0); },
                formatRp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); }
            }
        }
    </script>
    @endpush
@endsection

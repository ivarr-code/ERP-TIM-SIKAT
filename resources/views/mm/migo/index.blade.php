@extends('layouts.erp')

@section('title', 'Terima Barang (GR)')

@section('breadcrumb')
    <span>Pengadaan</span><span>/</span><span>Terima Barang</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Terima Barang &amp; Mutasi</h1>
            <x-module-pill module="MM" />
            <x-help-tip text="GR PO otomatis membuat serial & barcode Code 128 serta mendukung Dual UOM (butir & karat). Jika QC Gagal, barang diretur tanpa menambah stok." />
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Clean Underline Tabs --}}
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-200">
            @php
                $tabs = [
                    'gr_po' => ['label' => 'Terima PO', 'count' => $openPos->count()],
                    'gr_sto' => ['label' => 'Terima STO Cabang', 'count' => $transitStos->count()],
                    'transfer' => ['label' => 'Transfer Langsung', 'count' => null],
                    'return' => ['label' => 'Retur Pemasok', 'count' => null],
                ];
            @endphp
            @foreach($tabs as $key => $info)
                <a href="{{ route('mm.migo.index', ['tab' => $key]) }}"
                   class="px-4 py-2.5 text-xs font-semibold border-b-2 transition flex items-center gap-1.5 {{ $activeTab === $key ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    <span>{{ $info['label'] }}</span>
                    @if($info['count'])
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === $key ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $info['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- TAB 1: GR FROM PO --}}
        @if($activeTab === 'gr_po')
            <div class="erp-card p-6 space-y-5">
                <div class="flex flex-wrap items-end justify-between gap-4 pb-5 border-b border-slate-100">
                    <div class="w-full md:w-96">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Pilih PO Terbuka</label>
                        <form method="GET" action="{{ route('mm.migo.index') }}">
                            <input type="hidden" name="tab" value="gr_po">
                            <select name="po_id" onchange="this.form.submit()" class="erp-input font-mono text-xs">
                                @forelse($openPos as $po)
                                    <option value="{{ $po->id }}" @selected($selectedPo?->id === $po->id)>
                                        {{ $po->po_number }} — {{ $po->supplier->name }}
                                    </option>
                                @empty
                                    <option value="">Tidak ada PO terbuka</option>
                                @endforelse
                            </select>
                        </form>
                    </div>
                    @if($selectedPo)
                        <div class="text-xs text-slate-500">
                            Tujuan: <strong class="font-mono text-slate-800">{{ $selectedPo->destinationLocation->code }}</strong>
                        </div>
                    @endif
                </div>

                @if($selectedPo)
                    <form action="{{ route('mm.migo.gr-po') }}" method="POST" class="space-y-5">
                        @csrf
                        <input type="hidden" name="po_id" value="{{ $selectedPo->id }}">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">No. Surat Jalan *</label>
                                <input type="text" name="delivery_note_ref" required
                                       value="SJ-{{ strtoupper(substr($selectedPo->supplier->code, -3)) }}-{{ now()->format('Ymd') }}"
                                       class="erp-input font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan QC</label>
                                <input type="text" name="notes" placeholder="Opsional" class="erp-input">
                            </div>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="w-full erp-table">
                                <thead>
                                    <tr>
                                        <th class="text-left">Material</th>
                                        <th class="text-right w-28">Qty Terima</th>
                                        <th class="text-right w-28">Karat <x-help-tip text="Wajib diisi untuk material batu (Dual UOM)." /></th>
                                        <th class="text-right w-28">Berat (g)</th>
                                        <th class="text-left w-36">No. SPK</th>
                                        <th class="text-left w-36">Hasil QC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($selectedPo->items as $idx => $item)
                                        @php $rem = $item->qtyRemaining(); @endphp
                                        @if($rem > 0)
                                            <tr>
                                                <td>
                                                    <input type="hidden" name="items[{{ $idx }}][po_item_id]" value="{{ $item->id }}">
                                                    <div class="font-medium text-slate-900">{{ $item->material->name }}</div>
                                                    <div class="font-mono text-xs text-slate-400">
                                                        {{ $item->material->code }} · Sisa {{ \App\Support\ErpFormat::qty($rem) }} {{ $item->material->base_uom }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.001" min="0" max="{{ $rem }}"
                                                           name="items[{{ $idx }}][qty_received]" value="{{ $rem }}" required
                                                           class="erp-input text-right font-mono">
                                                </td>
                                                <td>
                                                    @if($item->material->has_dual_uom)
                                                        <input type="number" step="0.001" min="0.001"
                                                               name="items[{{ $idx }}][alt_qty_received]"
                                                               value="{{ max(0.01, round(($item->alt_qty_ordered ?? ($rem * 0.32)) - $item->alt_qty_received, 3)) }}"
                                                               required class="erp-input text-right font-mono">
                                                    @else
                                                        <div class="text-center text-slate-300">-</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <input type="number" step="0.001" min="0"
                                                           name="items[{{ $idx }}][actual_weight_gram]"
                                                           value="{{ $item->material->standard_weight_gram > 0 ? $item->material->standard_weight_gram : '' }}"
                                                           placeholder="gram" class="erp-input text-right font-mono">
                                                </td>
                                                <td>
                                                    <input type="text" name="items[{{ $idx }}][spk_number]"
                                                           placeholder="Opsional" class="erp-input font-mono text-xs uppercase">
                                                </td>
                                                <td>
                                                    <select name="items[{{ $idx }}][qc_status]" class="erp-input text-xs">
                                                        <option value="PASSED">Lolos QC</option>
                                                        <option value="RETURNED">Retur (Gagal)</option>
                                                    </select>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="erp-btn-mm">Simpan Penerimaan &amp; Buat Barcode</button>
                        </div>
                    </form>
                @else
                    <div class="py-8 text-center text-xs text-slate-400">
                        Tidak ada PO terbuka. <a href="{{ route('mm.po.create') }}" class="text-[#0a6ed1] font-medium hover:underline">Buat PO baru</a>
                    </div>
                @endif
            </div>
        @endif

        {{-- TAB 2: GR FROM STO --}}
        @if($activeTab === 'gr_sto')
            <div class="erp-card p-6 space-y-5" x-data="{ barcode: '{{ $selectedSto?->items->first()?->batch?->barcode ?? '' }}', stoLocId: {{ $selectedSto?->to_location_id ?? 'null' }} }">
                <div class="w-full md:w-96">
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Pilih STO Dalam Perjalanan</label>
                    <form method="GET" action="{{ route('mm.migo.index') }}">
                        <input type="hidden" name="tab" value="gr_sto">
                        <select name="sto_id" onchange="this.form.submit()" class="erp-input font-mono text-xs">
                            @forelse($transitStos as $sto)
                                <option value="{{ $sto->id }}" @selected($selectedSto?->id === $sto->id)>
                                    {{ $sto->sto_number }} — {{ $sto->fromLocation->code }} → {{ $sto->toLocation->code }}
                                </option>
                            @empty
                                <option value="">Tidak ada STO dalam perjalanan</option>
                            @endforelse
                        </select>
                    </form>
                </div>

                @if($selectedSto)
                    <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-1.5">
                        @foreach($selectedSto->items as $si)
                            <div class="flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-mono font-semibold text-slate-900">{{ $si->batch?->serial_number }}</span>
                                    <span class="text-slate-600 ml-1">{{ $si->material->name }}</span>
                                </div>
                                <span class="font-mono font-semibold text-amber-800">
                                    {{ \App\Support\ErpFormat::qty($si->qty_shipped - $si->qty_received) }} {{ $si->material->base_uom }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <form x-ref="grStoForm" action="{{ route('mm.migo.gr-sto') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="sto_id" value="{{ $selectedSto->id }}">

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Scan Barcode *</label>
                            <div class="flex flex-wrap gap-2">
                                <input type="text" name="scanned_barcode" x-model="barcode" required autofocus
                                       @keydown.enter.prevent="$refs.grStoForm.submit()"
                                       placeholder="Scan barcode atau pilih simulasi..."
                                       class="erp-input font-mono flex-1 min-w-[220px]">
                                <button type="button"
                                        @click="window.openBarcodeSimulator({ mode: 'in_transit', locationId: stoLocId, title: 'Pilih Barcode In-Transit', onSelect: (code) => { barcode = code; } })"
                                        class="erp-btn-secondary">Simulasi Scan</button>
                                <button type="button"
                                        @click="window.openCameraScanner({ onScan: (code) => { barcode = code; $refs.grStoForm.submit(); } })"
                                        class="erp-btn-secondary">Kamera</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Ref. Surat Jalan</label>
                                <input type="text" name="delivery_note_ref" value="{{ $selectedSto->sto_number }}" class="erp-input font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                                <input type="text" name="notes" placeholder="Opsional" class="erp-input">
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="erp-btn-mm">Konfirmasi Terima di {{ $selectedSto->toLocation->code }}</button>
                        </div>
                    </form>
                @else
                    <div class="py-8 text-center text-xs text-slate-400">Tidak ada STO yang sedang dikirim.</div>
                @endif
            </div>
        @endif

        {{-- TAB 3: TRANSFER --}}
        @if($activeTab === 'transfer')
            <div class="erp-card p-6" x-data="{ barcode: '', fromLoc: '{{ $locations->firstWhere('code','WH-PUSAT')?->id }}', hasDual: false }">
                <form action="{{ route('mm.migo.transfer') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Dari Lokasi *</label>
                            <select name="from_location_id" x-model="fromLoc" required class="erp-input">
                                @foreach($locations as $l)
                                    <option value="{{ $l->id }}">{{ $l->code }} — {{ $l->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Ke Lokasi *</label>
                            <select name="to_location_id" required class="erp-input">
                                @foreach($locations as $l)
                                    <option value="{{ $l->id }}" @selected($l->code === 'TOKO-PST')>{{ $l->code }} — {{ $l->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Barcode / Serial *</label>
                        <div class="flex flex-wrap gap-2">
                            <input type="text" name="barcode" x-model="barcode" required placeholder="Scan barcode..." class="erp-input font-mono flex-1">
                            <button type="button"
                                    @click="window.openBarcodeSimulator({ mode: 'available', locationId: fromLoc, title: 'Pilih Batch Transfer', onSelect: (code, item) => { barcode = code; hasDual = item.has_dual_uom; } })"
                                    class="erp-btn-secondary">Simulasi Scan</button>
                            <button type="button" @click="window.openCameraScanner({ onScan: (code) => { barcode = code; } })" class="erp-btn-secondary">Kamera</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Qty *</label>
                            <input type="number" step="0.001" min="0.001" name="qty" value="1" required class="erp-input font-mono">
                        </div>
                        <div x-show="hasDual">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Karat</label>
                            <input type="number" step="0.01" min="0" name="alt_qty" class="erp-input font-mono">
                        </div>
                        <div :class="hasDual ? '' : 'md:col-span-2'">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                            <input type="text" name="notes" placeholder="Opsional" class="erp-input">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="erp-btn-mm">Proses Transfer</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- TAB 4: RETURN --}}
        @if($activeTab === 'return')
            <div class="erp-card p-6" x-data="{ barcode: '', fromLoc: '{{ $locations->firstWhere('code','WH-PUSAT')?->id }}', hasDual: false }">
                <form action="{{ route('mm.migo.return') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi Asal *</label>
                            <select name="from_location_id" x-model="fromLoc" required class="erp-input">
                                @foreach($locations as $l)
                                    <option value="{{ $l->id }}">{{ $l->code }} — {{ $l->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Barcode / Serial *</label>
                            <div class="flex gap-2">
                                <input type="text" name="barcode" x-model="barcode" required placeholder="Scan barcode..." class="erp-input font-mono flex-1">
                                <button type="button"
                                        @click="window.openBarcodeSimulator({ mode: 'available', locationId: fromLoc, title: 'Pilih Batch Retur', onSelect: (code, item) => { barcode = code; hasDual = item.has_dual_uom; } })"
                                        class="erp-btn-secondary">Simulasi Scan</button>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Qty Retur *</label>
                            <input type="number" step="0.001" min="0.001" name="qty" value="1" required class="erp-input font-mono">
                        </div>
                        <div x-show="hasDual">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Karat</label>
                            <input type="number" step="0.01" min="0" name="alt_qty" class="erp-input font-mono">
                        </div>
                        <div :class="hasDual ? '' : 'md:col-span-2'">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Alasan Retur *</label>
                            <input type="text" name="notes" required placeholder="Contoh: Kadar tidak sesuai" class="erp-input">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="erp-btn-danger">Proses Retur</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- RECENT RECEIPTS (CLEAN 6-COLUMN TABLE) --}}
        <div class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 text-sm font-semibold text-slate-900">Riwayat Penerimaan</div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. GR</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Tipe &amp; Lokasi</th>
                            <th class="text-left">Ringkasan</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentGrs as $gr)
                            <tr>
                                <td><a href="{{ route('mm.migo.show', $gr) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $gr->gr_number }}</a></td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $gr->received_at->format('d M Y') }}</td>
                                <td class="text-xs"><span class="font-mono font-semibold text-slate-700">{{ $gr->gr_type }}</span> · {{ $gr->location->code }}</td>
                                <td class="text-xs text-slate-600">
                                    {{ $gr->items->first()?->material->name }}
                                    @if($gr->items->count() > 1) <span class="text-slate-400">+{{ $gr->items->count() - 1 }}</span> @endif
                                </td>
                                <td><x-status-badge :status="$gr->qc_status" /></td>
                                <td class="text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('mm.migo.show', $gr) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</a>
                                    @if($gr->qc_status === 'PASSED')
                                        <a href="{{ route('pdf.barcode.gr', $gr) }}" target="_blank" class="text-xs font-medium text-[#0a6ed1] hover:underline">Label PDF</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-8 text-xs text-slate-400">Belum ada dokumen penerimaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

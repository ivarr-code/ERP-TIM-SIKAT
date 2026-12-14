@extends('layouts.erp')

@section('title', 'Verifikasi Tagihan')

@section('breadcrumb')
    <span>Pengadaan</span><span>/</span><span>Verifikasi Tagihan</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Verifikasi Tagihan (3-Way)</h1>
            <x-module-pill module="MM" />
            <x-help-tip text="Mencocokkan Qty & Nominal Tagihan Pemasok terhadap PO dan Goods Receipt aktual. Jika selisih, posting FI-AP diblokir otomatis." />
        </div>
    </div>
@endsection

@section('content')
    <div class="space-y-6" x-data="miroForm(@js($grOptions), {{ $selectedGrId ?? 'null' }})">
        {{-- Verification Form Card (Full-width, Spacious) --}}
        <div class="erp-card p-6">
            @if($grOptions->isEmpty())
                <div class="py-8 text-center text-xs text-slate-400">
                    Belum ada penerimaan barang (GR) untuk diverifikasi. <a href="{{ route('mm.migo.index') }}" class="text-[#0a6ed1] font-medium hover:underline">Proses Terima Barang</a>
                </div>
            @else
                <form action="{{ route('mm.miro.store') }}" method="POST" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Dokumen GR (Ref. PO) *</label>
                            <select name="gr_id" x-model="selectedGrId" @change="onSelectGr()" required class="erp-input font-mono text-xs">
                                <template x-for="g in grOptions" :key="g.gr_id">
                                    <option :value="g.gr_id"
                                            x-text="`${g.gr_number} · ${g.po_number} · ${g.supplier_name}${g.already_matched ? ' (Cocok)' : ''}`"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Tanggal Faktur *</label>
                            <input type="date" name="invoice_date" required value="{{ now()->toDateString() }}" class="erp-input font-mono">
                        </div>
                    </div>

                    {{-- Clean 3-Way Reference Bar --}}
                    <template x-if="currentGr()">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-4 text-xs">
                            <div class="flex flex-wrap items-center gap-6">
                                <div>
                                    <span class="text-slate-400 block">1. PO Order</span>
                                    <strong class="font-mono text-slate-800" x-text="`Qty ${currentGr().po_qty} · ${formatRp(currentGr().po_amount)}`"></strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">2. GR Diterima</span>
                                    <strong class="font-mono text-emerald-700" x-text="`Qty ${currentGr().gr_qty} · ${formatRp(currentGr().gr_amount)}`"></strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">3. Status Match</span>
                                    <span class="font-semibold" :class="isLiveMatch() ? 'text-emerald-700' : 'text-rose-600'"
                                          x-text="isLiveMatch() ? 'Cocok (Siap Posting AP)' : 'Selisih (Posting AP Diblokir)'"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="fillExact()" class="erp-btn-secondary !py-1 !px-2.5 text-[11px]">Isi Sesuai GR</button>
                                <button type="button" @click="fillMismatch()" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-medium">Simulasi Selisih</button>
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">No. Faktur Pemasok *</label>
                            <input type="text" name="supplier_invoice_no" required value="FKT-{{ now()->format('Ymd') }}-01" class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Qty Tagihan *</label>
                            <input type="number" step="0.001" min="0.001" name="invoiced_qty" x-model.number="invoicedQty" required class="erp-input font-mono text-right">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Nominal Tagihan (Rp) *</label>
                            <input type="number" step="1" min="1" name="invoiced_amount" x-model.number="invoicedAmount" required class="erp-input font-mono text-right">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="erp-btn-mm">Verifikasi 3-Way Match</button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Clean 6-Column History Table --}}
        <div class="erp-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 text-sm font-semibold text-slate-900">Riwayat Verifikasi ({{ $invoices->count() }})</div>
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Verifikasi</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Pemasok &amp; Ref</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                            <tr class="{{ $highlightId === $inv->id ? 'bg-sky-50/50' : '' }}">
                                <td>
                                    <div class="font-mono text-xs font-semibold text-slate-900">{{ $inv->invoice_number }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $inv->supplier_invoice_no }}</div>
                                </td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $inv->invoice_date->format('d M Y') }}</td>
                                <td class="text-xs">
                                    <div class="font-medium text-slate-800">{{ $inv->supplier->name }}</div>
                                    <div class="font-mono text-[11px] text-slate-400">{{ $inv->purchaseOrder->po_number }} · {{ $inv->goodsReceipt->gr_number }}</div>
                                </td>
                                <td class="text-right font-mono text-xs font-semibold tabular-nums {{ $inv->three_way_match_status === 'MISMATCH' ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ \App\Support\ErpFormat::rupiah($inv->invoiced_amount) }}
                                </td>
                                <td class="space-x-1">
                                    <x-status-badge :status="$inv->three_way_match_status" />
                                    <x-status-badge :status="$inv->fi_ap_status" :label="$inv->fi_ap_status === 'PENDING' ? 'AP Diblokir' : null" />
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if($inv->fi_ap_status === 'POSTED_AP')
                                        <form action="{{ route('mm.miro.mark-paid', $inv) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium">Bayar</button>
                                        </form>
                                    @elseif($inv->fi_ap_status === 'PAID')
                                        <span class="text-xs font-medium text-emerald-700">Lunas</span>
                                    @else
                                        <x-help-tip :text="$inv->mismatch_reason ?? 'Selisih qty atau nominal.'" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada tagihan diverifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function miroForm(grOptions, defaultId) {
            const first = grOptions.find(g => String(g.gr_id) === String(defaultId)) || grOptions[0] || null;
            return {
                grOptions,
                selectedGrId: first ? first.gr_id : '',
                invoicedQty: first ? first.gr_qty : 0,
                invoicedAmount: first ? first.gr_amount : 0,
                currentGr() { return this.grOptions.find(g => String(g.gr_id) === String(this.selectedGrId)) || null; },
                onSelectGr() {
                    const g = this.currentGr();
                    if (g) { this.invoicedQty = g.gr_qty; this.invoicedAmount = g.gr_amount; }
                },
                fillExact() { this.onSelectGr(); },
                fillMismatch() {
                    const g = this.currentGr();
                    if (g) { this.invoicedQty = Number(g.gr_qty) + 2; this.invoicedAmount = Number(g.gr_amount) + 2500000; }
                },
                isLiveMatch() {
                    const g = this.currentGr();
                    if (!g) return false;
                    return Math.abs(Number(this.invoicedQty) - Number(g.gr_qty)) <= 0.001
                        && Math.abs(Number(this.invoicedAmount) - Number(g.gr_amount)) <= 1.0;
                },
                formatRp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); }
            }
        }
    </script>
    @endpush
@endsection

@extends('layouts.erp')

@section('title', 'Cek Stok Realtime')

@section('breadcrumb')
    <span>Gudang &amp; Stok</span><span>/</span><span>Cek Stok Realtime</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Cek Stok Realtime</h1>
            <x-module-pill module="MM" />
        </div>
        <a href="{{ route('mm.sto.create') }}" class="erp-btn-mm">+ Pindah Stok (STO)</a>
    </div>
@endsection

@section('content')
    <div x-data="{ tab: 'balance', detail: null }" class="space-y-5">
        {{-- Location Quick Filter Pills --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('mm.stock.index') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-medium border transition {{ ! request('location_id') ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                Semua Lokasi
            </a>
            @foreach($locationSummary as $ls)
                @php $isSel = (string) request('location_id') === (string) $ls['id']; @endphp
                <a href="{{ route('mm.stock.index', ['location_id' => $ls['id']]) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition flex items-center gap-2 {{ $isSel ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>{{ $ls['name'] }}</span>
                    @if($ls['in_transit_qty'] > 0)
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full {{ $isSel ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-700' }}">+{{ \App\Support\ErpFormat::qty($ls['in_transit_qty']) }} transit</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Search & Tabs Row --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('mm.stock.index') }}" class="flex flex-wrap items-center gap-2">
                @if(request('location_id'))<input type="hidden" name="location_id" value="{{ request('location_id') }}">@endif
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari material, serial, SPK..." class="erp-input !w-60">
                <select name="type" onchange="this.form.submit()" class="erp-input !w-auto">
                    <option value="">Semua Tipe</option>
                    <option value="RM" @selected(request('type') === 'RM')>RM</option>
                    <option value="SC" @selected(request('type') === 'SC')>SC</option>
                    <option value="FG" @selected(request('type') === 'FG')>FG</option>
                </select>
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 px-1 cursor-pointer">
                    <input type="checkbox" name="only_in_transit" value="1" onchange="this.form.submit()" @checked(request()->boolean('only_in_transit')) class="rounded border-slate-300 text-[#0a6ed1]">
                    <span>In-Transit</span>
                </label>
                <button type="submit" class="erp-btn-secondary">Cari</button>
            </form>

            <div class="inline-flex rounded-lg bg-slate-200/70 p-0.5 text-xs font-medium">
                <button type="button" @click="tab = 'balance'" :class="tab === 'balance' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'"
                        class="px-3 py-1.5 rounded-md transition">Saldo ({{ $balances->total() }})</button>
                <button type="button" @click="tab = 'ledger'" :class="tab === 'ledger' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'"
                        class="px-3 py-1.5 rounded-md transition">Mutasi ({{ $movements->count() }})</button>
            </div>
        </div>

        {{-- Clean 6-Column Stock Balance Table --}}
        <div x-show="tab === 'balance'" class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">Material</th>
                            <th class="text-left">Lokasi</th>
                            <th class="text-left">Serial / Batch</th>
                            <th class="text-right">Tersedia</th>
                            <th class="text-right">In-Transit</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($balances as $sb)
                            @php
                                $drawerPayload = [
                                    'material' => $sb->material->name,
                                    'code' => $sb->material->code,
                                    'type' => $sb->material->type,
                                    'location' => $sb->location->code.' — '.$sb->location->name,
                                    'serial' => $sb->batch->serial_number,
                                    'spk' => $sb->batch->spk_number ?? '-',
                                    'avail' => \App\Support\ErpFormat::qty($sb->qty_available).' '.$sb->material->base_uom,
                                    'alt' => $sb->material->has_dual_uom ? \App\Support\ErpFormat::qty($sb->alt_qty_available ?? 0, 2).' '.$sb->material->alt_uom : '-',
                                    'transit' => \App\Support\ErpFormat::qty($sb->qty_in_transit).' '.$sb->material->base_uom,
                                    'value' => \App\Support\ErpFormat::rupiah(($sb->qty_available + $sb->qty_in_transit) * $sb->material->standard_cost),
                                    'pdf' => route('pdf.barcode.batch', $sb->batch),
                                    'matUrl' => route('mm.materials.show', $sb->material),
                                ];
                            @endphp
                            <tr class="cursor-pointer" @click="detail = {{ \Illuminate\Support\Js::from($drawerPayload) }}">
                                <td>
                                    <div class="font-medium text-slate-900">{{ $sb->material->name }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $sb->material->code }}</div>
                                </td>
                                <td class="text-xs font-medium text-slate-700">{{ $sb->location->name }}</td>
                                <td class="font-mono text-xs text-slate-700">{{ $sb->batch->serial_number }}</td>
                                <td class="text-right font-mono text-xs font-semibold tabular-nums {{ $sb->qty_available > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                    {{ \App\Support\ErpFormat::qty($sb->qty_available) }} {{ $sb->material->base_uom }}
                                    @if($sb->material->has_dual_uom)
                                        <div class="text-[11px] text-slate-400">{{ \App\Support\ErpFormat::qty($sb->alt_qty_available ?? 0, 2) }} {{ $sb->material->alt_uom }}</div>
                                    @endif
                                </td>
                                <td class="text-right font-mono text-xs tabular-nums">
                                    @if($sb->qty_in_transit > 0)
                                        <x-status-badge status="IN_TRANSIT" :label="\App\Support\ErpFormat::qty($sb->qty_in_transit).' '.$sb->material->base_uom" />
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="text-right whitespace-nowrap space-x-2" @click.stop>
                                    <button type="button" @click="detail = {{ \Illuminate\Support\Js::from($drawerPayload) }}" class="text-xs font-medium text-slate-600 hover:text-[#0a6ed1]">Detail</button>
                                    <a href="{{ route('pdf.barcode.batch', $sb->batch) }}" target="_blank" class="text-xs font-medium text-[#0a6ed1] hover:underline">Label</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Tidak ada saldo stok sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($balances->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $balances->links() }}</div>
            @endif
        </div>

        {{-- Movement Ledger (5 Columns) --}}
        <div x-show="tab === 'ledger'" x-cloak class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Mutasi</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Material</th>
                            <th class="text-left">Rute</th>
                            <th class="text-right">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($movements as $mov)
                            <tr>
                                <td>
                                    <div class="font-mono text-xs font-semibold text-slate-800">{{ $mov->movement_number }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $mov->sapMovementCode() }}</div>
                                </td>
                                <td class="text-xs text-slate-500 whitespace-nowrap">{{ $mov->created_at->format('d M Y, H:i') }}</td>
                                <td class="text-xs font-medium text-slate-800">{{ $mov->material->name }}</td>
                                <td class="font-mono text-xs text-slate-500">{{ $mov->fromLocation?->code ?? 'EXT' }} → {{ $mov->toLocation?->code ?? 'EXT' }}</td>
                                <td class="text-right font-mono text-xs font-semibold tabular-nums">
                                    {{ \App\Support\ErpFormat::qty($mov->qty_base) }} {{ $mov->material->base_uom }}
                                    @if($mov->qty_alt !== null)
                                        <span class="text-slate-400">({{ \App\Support\ErpFormat::qty($mov->qty_alt, 2) }} {{ $mov->material->alt_uom }})</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Slide-Over Detail Drawer --}}
        <div x-show="detail" x-cloak class="fixed inset-0 z-50 flex justify-end bg-slate-900/45">
            <div @click.away="detail = null" class="bg-white w-full max-w-sm h-full shadow-2xl flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">Detail Stok Batch</h3>
                    <button @click="detail = null" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <template x-if="detail">
                    <div class="p-6 space-y-4 text-xs flex-1 overflow-y-auto">
                        <div>
                            <div class="text-sm font-semibold text-slate-900" x-text="detail.material"></div>
                            <div class="font-mono text-slate-400 mt-0.5" x-text="`${detail.code} · ${detail.type}`"></div>
                        </div>
                        <dl class="divide-y divide-slate-100 border-y border-slate-100">
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Serial</dt><dd class="font-mono font-semibold text-slate-800" x-text="detail.serial"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Ref. SPK</dt><dd class="font-mono font-semibold text-amber-700" x-text="detail.spk"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Lokasi</dt><dd class="font-medium text-slate-800" x-text="detail.location"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Tersedia</dt><dd class="font-mono font-semibold text-emerald-700" x-text="detail.avail"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Dual UOM</dt><dd class="font-mono text-slate-800" x-text="detail.alt"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">In-Transit</dt><dd class="font-mono text-slate-800" x-text="detail.transit"></dd></div>
                            <div class="py-2.5 flex justify-between"><dt class="text-slate-400">Valuasi</dt><dd class="font-mono font-semibold text-slate-900" x-text="detail.value"></dd></div>
                        </dl>
                        <div class="flex gap-2 pt-2">
                            <a :href="detail.matUrl" class="erp-btn-secondary flex-1">Master Material</a>
                            <a :href="detail.pdf" target="_blank" class="erp-btn-pdf flex-1">Cetak Label PDF</a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection

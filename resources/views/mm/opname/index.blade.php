@extends('layouts.erp')

@section('title', 'Stock Opname')

@section('breadcrumb')
    <span>Gudang &amp; Stok</span><span>/</span><span>Stock Opname</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Stock Opname</h1>
            <x-module-pill module="MM" />
            <x-help-tip text="Hitung fisik stok per lokasi dengan scan barcode. Selisih > 1% disoroti merah dan memerlukan persetujuan Manager untuk penyesuaian stok." />
        </div>
        <button type="button" @click="$dispatch('open-opname-modal')" class="erp-btn-mm">+ Mulai Opname</button>
    </div>
@endsection

@section('content')
    <div x-data="{ openModal: false }" @open-opname-modal.window="openModal = true">
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">No. Dokumen</th>
                            <th class="text-left">Tanggal</th>
                            <th class="text-left">Lokasi</th>
                            <th class="text-left">Ringkasan</th>
                            <th class="text-left">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($inventories as $pi)
                            @php $hv = $pi->highVarianceCount(); @endphp
                            <tr>
                                <td><a href="{{ route('mm.opname.show', $pi) }}" class="font-mono text-xs font-semibold text-[#0a6ed1] hover:underline">{{ $pi->doc_number }}</a></td>
                                <td class="text-xs text-slate-600 whitespace-nowrap">{{ $pi->count_date->format('d M Y') }}</td>
                                <td class="text-xs font-medium text-slate-800">{{ $pi->location->name }}</td>
                                <td class="text-xs">
                                    <span class="text-slate-600">{{ $pi->items->count() }} batch</span>
                                    @if($hv > 0)
                                        <span class="ml-1.5 text-[11px] font-semibold text-rose-600">· {{ $hv }} varian &gt; 1%</span>
                                    @endif
                                </td>
                                <td><x-status-badge :status="$pi->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('mm.opname.show', $pi) }}" class="text-xs font-medium text-[#0a6ed1] hover:underline">
                                        {{ $pi->status === 'COUNTING' ? 'Hitung →' : 'Detail →' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-xs text-slate-400">Belum ada dokumen stock opname.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Start Opname --}}
        <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[2px]">
            <div @click.away="openModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900">Mulai Stock Opname</h3>
                    <button @click="openModal = false" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <form action="{{ route('mm.opname.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Lokasi *</label>
                        <select name="location_id" required class="erp-input">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Tanggal Hitung *</label>
                        <input type="date" name="count_date" value="{{ now()->toDateString() }}" required class="erp-input font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Catatan</label>
                        <input type="text" name="notes" placeholder="Opsional" class="erp-input">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openModal = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-mm">Buat Lembar Hitung</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

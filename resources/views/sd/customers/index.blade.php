@extends('layouts.erp')

@section('title', 'Pelanggan')

@section('breadcrumb')
    <span>Master Data</span><span>/</span><span>Pelanggan</span>
@endsection

@section('page-header')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="font-display text-xl font-bold text-slate-900 tracking-tight">Daftar Pelanggan</h1>
            <x-module-pill module="SD" />
        </div>
        <button type="button" @click="$dispatch('open-customer-modal')" class="erp-btn-sd">+ Pelanggan Baru</button>
    </div>
@endsection

@section('content')
    <div x-data="{ showModal: false, editItem: null }" @open-customer-modal.window="editItem = null; showModal = true">
        {{-- Clean 6-Column Table --}}
        <div class="erp-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full erp-table">
                    <thead>
                        <tr>
                            <th class="text-left">Pelanggan</th>
                            <th class="text-left">Segmen</th>
                            <th class="text-left">Cabang</th>
                            <th class="text-left">Termin</th>
                            <th class="text-right">Piutang AR</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $c)
                            <tr>
                                <td>
                                    <div class="font-medium text-slate-900">{{ $c->name }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $c->code }}{{ $c->phone && $c->phone !== '-' ? ' · '.$c->phone : '' }}</div>
                                </td>
                                <td>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $c->type === 'VIP' ? 'bg-amber-50 text-amber-700' : ($c->type === 'CORPORATE' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $c->type }}
                                    </span>
                                </td>
                                <td class="text-xs text-slate-600">{{ $c->branchLocation?->name ?? 'Semua' }}</td>
                                <td class="font-mono text-xs text-slate-600">{{ $c->paymentTermLabel() }}</td>
                                <td class="text-right font-mono text-xs font-semibold tabular-nums {{ $c->ar_outstanding > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ \App\Support\ErpFormat::rupiah($c->ar_outstanding) }}
                                </td>
                                <td class="text-right">
                                    <button type="button"
                                            @click="editItem = {{ \Illuminate\Support\Js::from($c->only(['id','code','name','type','phone','email','address','branch_location_id','payment_term_days'])) }}; showModal = true"
                                            class="text-xs font-medium text-[#0a6ed1] hover:underline">Ubah</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Create / Edit Modal --}}
        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[2px]">
            <div @click.away="showModal = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-900" x-text="editItem ? `Ubah Pelanggan (${editItem.code})` : 'Pelanggan Baru'"></h3>
                    <button @click="showModal = false" class="p-1 rounded-lg text-slate-400 hover:bg-slate-100">✕</button>
                </div>
                <form :action="editItem ? `{{ url('/sd/customers') }}/${editItem.id}` : '{{ route('sd.customers.store') }}'" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>
                    <div class="grid grid-cols-2 gap-4">
                        <div x-show="!editItem">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Kode *</label>
                            <input type="text" name="code" :required="!editItem" placeholder="CUST-005" class="erp-input font-mono uppercase">
                        </div>
                        <div :class="editItem ? 'col-span-2' : ''">
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Segmen *</label>
                            <select name="type" :value="editItem ? editItem.type : 'RETAIL'" required class="erp-input">
                                <option value="RETAIL">Retail</option>
                                <option value="VIP">VIP</option>
                                <option value="BOUTIQUE">Boutique</option>
                                <option value="CORPORATE">Corporate</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Nama *</label>
                        <input type="text" name="name" :value="editItem ? editItem.name : ''" required class="erp-input">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Cabang Utama</label>
                            <select name="branch_location_id" :value="editItem ? (editItem.branch_location_id || '') : ''" class="erp-input">
                                <option value="">Semua Cabang</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Termin (hari) *</label>
                            <input type="number" name="payment_term_days" min="0" max="180" :value="editItem ? editItem.payment_term_days : 0" required class="erp-input font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Telepon</label>
                            <input type="text" name="phone" :value="editItem ? (editItem.phone || '') : ''" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">Email</label>
                            <input type="email" name="email" :value="editItem ? (editItem.email || '') : ''" class="erp-input">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">Alamat</label>
                        <textarea name="address" rows="2" class="erp-input" x-text="editItem ? (editItem.address || '') : ''"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showModal = false" class="erp-btn-secondary">Batal</button>
                        <button type="submit" class="erp-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

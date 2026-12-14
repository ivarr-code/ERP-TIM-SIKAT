<div x-data="barcodeModalManager()" x-cloak class="no-print">
    {{-- SIMULASI SCAN MODAL --}}
    <div x-show="simOpen"
         x-transition.opacity.duration.150ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
         @keydown.escape.window="simOpen = false">
        <div @click.away="simOpen = false"
             class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[82vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h2v12H4zm4 0h1v12H8zm3 0h2v12h-2zm4 0h1v12h-1zm3 0h2v12h-2z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-semibold text-slate-900" x-text="simTitle"></h3>
                </div>
                <button @click="simOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">✕</button>
            </div>

            <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap gap-2 items-center">
                <input type="text" x-model="search"
                       placeholder="Cari serial, SPK, atau nama item..."
                       class="erp-input flex-1 min-w-[200px]">
                <select x-model="mode" @change="fetchBarcodes()" class="erp-input !w-auto">
                    <option value="available">Tersedia</option>
                    <option value="in_transit">Dalam Perjalanan</option>
                    <option value="all">Semua</option>
                </select>
                <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer px-1">
                    <input type="checkbox" x-model="filterByLocation" @change="fetchBarcodes()" :disabled="!initialLocationId" class="rounded border-slate-300 text-[#0a6ed1]">
                    <span>Lokasi aktif</span>
                </label>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                <div x-show="loading" class="p-10 text-center text-xs text-slate-400">Memuat barcode aktif...</div>
                <div x-show="!loading && filteredItems().length === 0" class="p-10 text-center text-xs text-slate-500">
                    Tidak ada barcode yang sesuai.
                    <template x-if="filterByLocation">
                        <button @click="filterByLocation = false; fetchBarcodes()" class="block mx-auto mt-2 text-[#0a6ed1] font-medium hover:underline">
                            Tampilkan semua lokasi
                        </button>
                    </template>
                </div>
                <template x-for="item in filteredItems()" :key="item.batch_id + '-' + item.location_id">
                    <div @click="pickBarcode(item)"
                         class="px-5 py-3 hover:bg-slate-50 cursor-pointer flex items-center justify-between gap-4 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-900" x-text="item.serial_number"></span>
                                <span class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-slate-100 text-slate-600" x-text="item.location_code"></span>
                                <span x-show="item.spk_number" class="text-[11px] font-mono text-amber-700" x-text="item.spk_number"></span>
                            </div>
                            <div class="text-xs text-slate-500 truncate mt-0.5" x-text="item.material_name"></div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right tabular-nums">
                                <div x-show="item.qty_available > 0" class="text-xs font-semibold text-emerald-700">
                                    <span x-text="item.qty_available"></span> <span x-text="item.base_uom"></span>
                                </div>
                                <div x-show="item.has_dual_uom && item.alt_qty_available !== null && item.qty_available > 0" class="text-[10.5px] text-slate-400">
                                    <span x-text="item.alt_qty_available"></span> <span x-text="item.alt_uom"></span>
                                </div>
                                <div x-show="item.qty_in_transit > 0" class="text-[11px] font-medium text-amber-700">
                                    Transit: <span x-text="item.qty_in_transit"></span>
                                </div>
                            </div>
                            <button type="button" @click.stop="pickBarcode(item)"
                                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">
                                Pilih
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- CAMERA SCANNER MODAL --}}
    <div x-show="camOpen"
         x-transition.opacity.duration.150ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4"
         @keydown.escape.window="closeCamera()">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <span class="text-sm font-semibold text-slate-900">Scan Kamera</span>
                <button @click="closeCamera()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">✕</button>
            </div>
            <div class="p-5 space-y-3">
                <div id="erp-camera-reader" class="w-full min-h-[240px] bg-slate-900 rounded-xl overflow-hidden"></div>
                <p x-show="camError" x-text="camError" class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg p-3"></p>
                <div class="flex justify-end">
                    <button @click="closeCamera()" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function barcodeModalManager() {
        return {
            simOpen: false,
            simTitle: 'Simulasi Scan Barcode',
            search: '',
            mode: 'available',
            initialLocationId: null,
            materialId: null,
            filterByLocation: false,
            items: [],
            loading: false,
            fetchCtrl: null,
            onSelectCallback: null,

            camOpen: false,
            camError: '',
            camInstance: null,
            onCamCallback: null,

            init() {
                window.openBarcodeSimulator = (opts = {}) => {
                    this.simTitle = opts.title || 'Pilih Barcode Aktif';
                    this.mode = opts.mode || 'available';
                    this.initialLocationId = opts.locationId || null;
                    this.materialId = opts.materialId || null;
                    this.filterByLocation = Boolean(opts.locationId);
                    this.search = '';
                    this.onSelectCallback = opts.onSelect || null;
                    this.simOpen = true;
                    this.fetchBarcodes();
                };

                window.openCameraScanner = (opts = {}) => {
                    this.camError = '';
                    this.onCamCallback = opts.onScan || null;
                    this.camOpen = true;
                    this.$nextTick(() => this.startCamera());
                };
            },

            filteredItems() {
                const q = (this.search || '').trim().toLowerCase();
                if (!q) return this.items;
                return this.items.filter(item =>
                    (item.serial_number && item.serial_number.toLowerCase().includes(q)) ||
                    (item.barcode && item.barcode.toLowerCase().includes(q)) ||
                    (item.spk_number && item.spk_number.toLowerCase().includes(q)) ||
                    (item.material_code && item.material_code.toLowerCase().includes(q)) ||
                    (item.material_name && item.material_name.toLowerCase().includes(q)) ||
                    (item.location_code && item.location_code.toLowerCase().includes(q))
                );
            },

            async fetchBarcodes() {
                if (this.fetchCtrl) this.fetchCtrl.abort();
                this.fetchCtrl = new AbortController();
                this.loading = true;
                try {
                    const params = new URLSearchParams({ mode: this.mode });
                    if (this.filterByLocation && this.initialLocationId) params.set('location_id', this.initialLocationId);
                    if (this.materialId) params.set('material_id', this.materialId);
                    const res = await fetch(`{{ route('api.barcodes.active') }}?${params.toString()}`, { signal: this.fetchCtrl.signal });
                    const data = await res.json();
                    this.items = data.items || [];
                } catch (e) {
                    if (e.name !== 'AbortError') this.items = [];
                } finally {
                    this.loading = false;
                }
            },

            pickBarcode(item) {
                this.simOpen = false;
                if (typeof this.onSelectCallback === 'function') {
                    this.onSelectCallback(item.barcode, item);
                }
            },

            ensureQrLib() {
                if (typeof Html5Qrcode !== 'undefined') return Promise.resolve();
                return new Promise((resolve, reject) => {
                    const existing = document.getElementById('erp-html5-qrcode-lib');
                    if (existing) {
                        existing.addEventListener('load', resolve, { once: true });
                        existing.addEventListener('error', reject, { once: true });
                        return;
                    }
                    const s = document.createElement('script');
                    s.id = 'erp-html5-qrcode-lib';
                    s.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            },

            async startCamera() {
                try {
                    await this.ensureQrLib();
                } catch (_) {
                    this.camError = 'Gagal memuat modul kamera — gunakan "Simulasi Scan" atau scanner USB.';
                    return;
                }
                if (typeof Html5Qrcode === 'undefined') {
                    this.camError = 'Kamera tidak tersedia — gunakan "Simulasi Scan" atau scanner USB.';
                    return;
                }
                try {
                    this.camInstance = new Html5Qrcode('erp-camera-reader');
                    await this.camInstance.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 280, height: 120 } },
                        (decodedText) => {
                            const cb = this.onCamCallback;
                            this.closeCamera();
                            if (typeof cb === 'function') cb(decodedText);
                        },
                        () => {}
                    );
                } catch (err) {
                    this.camError = 'Izin kamera ditolak atau tidak ditemukan. Gunakan "Simulasi Scan".';
                }
            },

            async closeCamera() {
                if (this.camInstance) {
                    try { await this.camInstance.stop(); } catch (_) {}
                    try { this.camInstance.clear(); } catch (_) {}
                    this.camInstance = null;
                }
                this.camOpen = false;
            }
        }
    }
</script>

<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\MaterialBatch;
use App\Models\PhysicalInventory;
use App\Models\PhysicalInventoryItem;
use App\Models\StockBalance;
use App\Services\DocumentNumberService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PhysicalInventoryController extends Controller
{
    public function index(): View
    {
        $inventories = PhysicalInventory::with(['location', 'creator', 'approver', 'items'])
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $locations = Location::orderBy('id')->get();

        return view('mm.opname.index', compact('inventories', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'count_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $pi = DB::transaction(function () use ($data) {
                $balances = StockBalance::with(['material', 'batch'])
                    ->where('location_id', $data['location_id'])
                    ->where('qty_available', '>', 0)
                    ->get();

                if ($balances->isEmpty()) {
                    throw new \RuntimeException('Tidak ada stok tersedia (qty_available > 0) di lokasi tersebut untuk dibuatkan lembar opname.');
                }

                $pi = PhysicalInventory::create([
                    'doc_number' => DocumentNumberService::next('PI', 'physical_inventories', 'doc_number'),
                    'location_id' => $data['location_id'],
                    'count_date' => $data['count_date'],
                    'status' => 'COUNTING',
                    'fi_status' => 'PENDING',
                    'notes' => $data['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                foreach ($balances as $b) {
                    $item = new PhysicalInventoryItem([
                        'physical_inventory_id' => $pi->id,
                        'material_id' => $b->material_id,
                        'batch_id' => $b->batch_id,
                        'system_qty' => $b->qty_available,
                        'counted_qty' => 0,
                        'system_alt_qty' => $b->material->has_dual_uom ? ($b->alt_qty_available ?? 0) : null,
                        'counted_alt_qty' => $b->material->has_dual_uom ? 0 : null,
                    ]);
                    $item->recalculateVariance();
                    $item->save();
                }

                return $pi;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mm.opname.show', $pi)
            ->with('success', "Lembar Stock Opname <strong>{$pi->doc_number}</strong> berhasil digenerate ({$pi->items()->count()} batch). Silakan scan barcode fisik untuk menghitung.");
    }

    public function show(PhysicalInventory $opname): View
    {
        $opname->load(['location', 'creator', 'approver', 'items.material', 'items.batch']);

        return view('mm.opname.show', compact('opname'));
    }

    public function scan(Request $request, PhysicalInventory $opname): RedirectResponse
    {
        if ($opname->status !== 'COUNTING') {
            return back()->with('error', 'Dokumen opname sudah dikunci (tidak dalam status COUNTING).');
        }

        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:60'],
            'increment_qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $barcode = trim($data['barcode']);
        $inc = (float) ($data['increment_qty'] ?? 1);

        $batch = MaterialBatch::where('barcode', $barcode)->orWhere('serial_number', $barcode)->first();
        if (! $batch) {
            return back()->with('error', "Barcode '{$barcode}' tidak ditemukan di master batch.");
        }

        $item = PhysicalInventoryItem::where('physical_inventory_id', $opname->id)
            ->where('batch_id', $batch->id)
            ->first();

        if (! $item) {
            return back()->with('error', "Batch '{$batch->serial_number}' tidak terdaftar pada lembar opname lokasi {$opname->location->code}.");
        }

        $item->counted_qty = round($item->counted_qty + $inc, 3);
        if ($item->material->has_dual_uom && $item->system_qty > 0 && $item->system_alt_qty !== null) {
            $caratPerUnit = $item->system_alt_qty / $item->system_qty;
            $item->counted_alt_qty = round($item->counted_qty * $caratPerUnit, 3);
        }
        $item->recalculateVariance();
        $item->save();

        return back()->with('success', "Scan berhasil: <strong>{$batch->serial_number}</strong> (+{$inc} {$item->material->base_uom}) → Hitungan: <strong>{$item->counted_qty}</strong> (Selisih: {$item->difference_qty}, Varian: {$item->variance_pct}%).");
    }

    public function saveCounts(Request $request, PhysicalInventory $opname): RedirectResponse
    {
        if ($opname->status !== 'COUNTING') {
            return back()->with('error', 'Dokumen opname tidak dalam status COUNTING.');
        }

        $data = $request->validate([
            'action' => ['required', 'in:save,match_system,submit'],
            'items' => ['nullable', 'array'],
            'items.*.counted_qty' => ['required', 'numeric', 'gte:0'],
            'items.*.counted_alt_qty' => ['nullable', 'numeric', 'gte:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($opname, $data) {
            $opname->load('items.material');
            foreach ($opname->items as $item) {
                if ($data['action'] === 'match_system') {
                    $item->counted_qty = $item->system_qty;
                    if ($item->material->has_dual_uom) {
                        $item->counted_alt_qty = $item->system_alt_qty;
                    }
                } elseif (isset($data['items'][$item->id])) {
                    $row = $data['items'][$item->id];
                    $item->counted_qty = (float) $row['counted_qty'];
                    if ($item->material->has_dual_uom && isset($row['counted_alt_qty']) && $row['counted_alt_qty'] !== '') {
                        $item->counted_alt_qty = (float) $row['counted_alt_qty'];
                    }
                    $item->notes = $row['notes'] ?? null;
                }
                $item->recalculateVariance();
                $item->save();
            }

            if ($data['action'] === 'submit') {
                $opname->update(['status' => 'PENDING_APPROVAL']);
            }
        });

        return match ($data['action']) {
            'match_system' => back()->with('success', 'Seluruh qty hitungan diisi mengikuti qty sistem sebagai baseline.'),
            'submit' => back()->with('success', "Dokumen opname <strong>{$opname->doc_number}</strong> diajukan untuk <strong>Approval Manager</strong> sebelum posting penyesuaian stok."),
            default => back()->with('success', 'Hasil hitungan fisik & kalkulasi varian berhasil disimpan.'),
        };
    }

    public function approve(PhysicalInventory $opname, StockService $stock): RedirectResponse
    {
        if ($opname->status !== 'PENDING_APPROVAL') {
            return back()->with('error', 'Hanya dokumen berstatus PENDING_APPROVAL yang dapat disetujui & diposting.');
        }

        DB::transaction(function () use ($opname, $stock) {
            $opname->load('items.material', 'items.batch');

            foreach ($opname->items as $item) {
                $item->recalculateVariance();
                $item->save();

                $stock->adjustStock(
                    materialId: $item->material_id,
                    batchId: $item->batch_id,
                    locationId: $opname->location_id,
                    newQtyBase: (float) $item->counted_qty,
                    newQtyAlt: $item->material->has_dual_uom ? (float) ($item->counted_alt_qty ?? 0) : null,
                    physicalInventoryId: $opname->id,
                    notes: "Stock Opname {$opname->doc_number} (Sys: {$item->system_qty} → Act: {$item->counted_qty}, Var: {$item->variance_pct}%)"
                );
            }

            $opname->update([
                'status' => 'POSTED',
                'fi_status' => 'POSTED_INVENTORY',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        });

        return back()->with('success', "Stock Opname <strong>{$opname->doc_number}</strong> disetujui &amp; <strong>POSTED</strong>! Saldo stok dan jurnal pergerakan <code>OPNAME_ADJ</code> (Mov 701/702) telah diperbarui.");
    }
}

<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\GrItem;
use App\Models\Location;
use App\Models\MaterialBatch;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\StockBalance;
use App\Models\StockTransportOrder;
use App\Models\StoItem;
use App\Services\BarcodeService;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GoodsMovementController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->string('tab', 'gr_po')->toString();

        $openPos = PurchaseOrder::with(['supplier', 'destinationLocation', 'items.material'])
            ->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])
            ->orderBy('due_date')
            ->get();

        $selectedPo = null;
        if ($request->filled('po_id')) {
            $selectedPo = $openPos->firstWhere('id', $request->integer('po_id'));
            $activeTab = 'gr_po';
        } elseif ($openPos->isNotEmpty() && $activeTab === 'gr_po') {
            $selectedPo = $openPos->first();
        }

        $transitStos = StockTransportOrder::with(['fromLocation', 'toLocation', 'items.material', 'items.batch'])
            ->where('status', 'DELIVERED_IN_TRANSIT')
            ->latest()
            ->get();

        $selectedSto = null;
        if ($request->filled('sto_id')) {
            $selectedSto = $transitStos->firstWhere('id', $request->integer('sto_id'));
            $activeTab = 'gr_sto';
        } elseif ($transitStos->isNotEmpty() && $activeTab === 'gr_sto') {
            $selectedSto = $transitStos->first();
        }

        $locations = Location::orderBy('id')->get();
        $recentGrs = GoodsReceipt::with(['location', 'receiver', 'items.material', 'items.batch'])
            ->latest()
            ->limit(15)
            ->get();

        return view('mm.migo.index', compact(
            'activeTab',
            'openPos',
            'selectedPo',
            'transitStos',
            'selectedSto',
            'locations',
            'recentGrs'
        ));
    }

    /**
     * GR from Purchase Order (Mov 101) + Auto Serial/Barcode Generation + Dual UOM + QC Rejection
     */
    public function storeGrPo(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'po_id' => ['required', 'exists:purchase_orders,id'],
            'delivery_note_ref' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_item_id' => ['required', 'exists:po_items,id'],
            'items.*.qty_received' => ['required', 'numeric', 'gte:0'],
            'items.*.alt_qty_received' => ['nullable', 'numeric', 'gte:0'],
            'items.*.actual_weight_gram' => ['nullable', 'numeric', 'gte:0'],
            'items.*.spk_number' => ['nullable', 'string', 'max:50'],
            'items.*.qc_status' => ['required', 'in:PASSED,RETURNED'],
        ]);

        try {
            $gr = DB::transaction(function () use ($data, $stock) {
                $po = PurchaseOrder::with(['items.material', 'supplier', 'purchaseRequisition'])->lockForUpdate()->findOrFail($data['po_id']);
                if (! in_array($po->status, ['OPEN', 'PARTIAL_RECEIVED'], true)) {
                    throw new \RuntimeException("PO {$po->po_number} sudah tidak terbuka untuk GR.");
                }

                $nonZeroRows = collect($data['items'])->filter(fn ($r) => (float) $r['qty_received'] > 0);
                if ($nonZeroRows->isEmpty()) {
                    throw new \RuntimeException('Masukkan minimal 1 item dengan Qty diterima > 0.');
                }

                $allReturned = $nonZeroRows->every(fn ($r) => $r['qc_status'] === 'RETURNED');
                $gr = GoodsReceipt::create([
                    'gr_number' => DocumentNumberService::next('GR', 'goods_receipts', 'gr_number'),
                    'gr_type' => 'PO',
                    'reference_id' => $po->id,
                    'location_id' => $po->destination_location_id,
                    'delivery_note_ref' => trim($data['delivery_note_ref']),
                    'qc_status' => $allReturned ? 'RETURNED' : 'PASSED',
                    'fi_status' => $allReturned ? 'NO_POSTING_RETURNED' : 'POSTED_INVENTORY',
                    'notes' => $data['notes'] ?? null,
                    'received_by' => auth()->id(),
                    'received_at' => now(),
                ]);

                $generatedSerials = [];

                foreach ($nonZeroRows as $row) {
                    $poItem = PoItem::with('material')->where('po_id', $po->id)->findOrFail($row['po_item_id']);
                    $material = $poItem->material;
                    $qty = (float) $row['qty_received'];

                    if ($qty > $poItem->qtyRemaining() + 0.0001) {
                        throw new \RuntimeException("Qty terima {$material->code} ({$qty}) melebihi sisa PO ({$poItem->qtyRemaining()}).");
                    }

                    $altQty = null;
                    if ($material->has_dual_uom) {
                        $altQty = isset($row['alt_qty_received']) && $row['alt_qty_received'] !== ''
                            ? (float) $row['alt_qty_received']
                            : null;
                        if ($altQty === null || $altQty <= 0) {
                            throw new \RuntimeException("Material batu {$material->code} memiliki Dual UOM — wajib mengisi berat dalam {$material->alt_uom}!");
                        }
                    }

                    $actualWeight = isset($row['actual_weight_gram']) && $row['actual_weight_gram'] !== ''
                        ? (float) $row['actual_weight_gram']
                        : ($material->standard_weight_gram > 0 ? $material->standard_weight_gram : null);
                    $spk = ! empty($row['spk_number']) ? strtoupper(trim($row['spk_number'])) : null;

                    if ($row['qc_status'] === 'PASSED') {
                        // Auto-generate serial & barcode: {TYPE}-{CATEGORY}-{PURITY}-{YYMM}-{SEQ4}
                        $serial = DocumentNumberService::nextSerial($material);
                        $batch = MaterialBatch::create([
                            'material_id' => $material->id,
                            'serial_number' => $serial,
                            'barcode' => $serial,
                            'spk_number' => $spk,
                            'po_id' => $po->id,
                            'supplier_id' => $po->supplier_id,
                            'actual_weight_gram' => $actualWeight,
                            'actual_carat' => $altQty,
                            'purity' => $material->purity,
                            'received_at' => now(),
                            'status' => 'ACTIVE',
                        ]);

                        GrItem::create([
                            'gr_id' => $gr->id,
                            'po_item_id' => $poItem->id,
                            'material_id' => $material->id,
                            'batch_id' => $batch->id,
                            'qty_received' => $qty,
                            'alt_qty_received' => $altQty,
                            'actual_weight_gram' => $actualWeight,
                            'spk_number' => $spk,
                            'qc_status' => 'PASSED',
                        ]);

                        // Update PO received qty
                        $poItem->qty_received = round($poItem->qty_received + $qty, 3);
                        if ($altQty !== null) {
                            $poItem->alt_qty_received = round($poItem->alt_qty_received + $altQty, 3);
                        }
                        $poItem->save();

                        // Immediately add to stock_balances (visible to SD ATP check!)
                        $stock->addStock(
                            materialId: $material->id,
                            batchId: $batch->id,
                            locationId: $po->destination_location_id,
                            qtyBase: $qty,
                            qtyAlt: $altQty,
                            movementType: 'GR_PO',
                            referenceType: 'GR',
                            referenceId: $gr->id,
                            notes: "GR {$gr->gr_number} dari {$po->po_number} (SJ: {$gr->delivery_note_ref})"
                        );

                        $generatedSerials[] = $serial;
                    } else {
                        // QC Failed -> Returned to supplier (NO stock added!)
                        GrItem::create([
                            'gr_id' => $gr->id,
                            'po_item_id' => $poItem->id,
                            'material_id' => $material->id,
                            'batch_id' => null,
                            'qty_received' => $qty,
                            'alt_qty_received' => $altQty,
                            'actual_weight_gram' => $actualWeight,
                            'spk_number' => $spk,
                            'qc_status' => 'RETURNED',
                        ]);

                        $stock->logMovement(
                            movementType: 'GI_RETURN',
                            materialId: $material->id,
                            batchId: null,
                            fromLocationId: null,
                            toLocationId: null,
                            qtyBase: $qty,
                            qtyAlt: $altQty,
                            referenceType: 'GR',
                            referenceId: $gr->id,
                            notes: "QC GAGAL / Retur Supplier pada {$gr->gr_number} ({$po->po_number}) — stok tidak ditambahkan"
                        );
                    }
                }

                // Refresh PO status
                $po->load('items');
                $allReceived = $po->items->every(fn ($i) => $i->qtyRemaining() <= 0.0001);
                $anyReceived = $po->items->some(fn ($i) => $i->qty_received > 0);
                if ($allReceived) {
                    $po->update(['status' => 'RECEIVED']);
                } elseif ($anyReceived) {
                    $po->update(['status' => 'PARTIAL_RECEIVED']);
                }

                DocumentFlowService::updateDocStatus('PO', $po->id, $po->status);

                $flowNote = $allReturned
                    ? 'QC GAGAL — dikembalikan ke supplier (stok tidak ditambah)'
                    : 'Serial auto-generated: '.implode(', ', $generatedSerials);
                DocumentFlowService::record('PO', $po->id, 'GR', $gr->gr_number, $gr->id, $gr->fi_status, $flowNote);

                if ($po->pr_id) {
                    DocumentFlowService::record('PR', $po->pr_id, 'GR', $gr->gr_number, $gr->id, $gr->fi_status, $flowNote);
                    if ($po->purchaseRequisition?->source_so_id) {
                        DocumentFlowService::record('SO', $po->purchaseRequisition->source_so_id, 'GR', $gr->gr_number, $gr->id, $gr->fi_status, 'Stok shortage diterima di gudang: '.$flowNote);
                    }
                }

                return $gr;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $gr->qc_status === 'RETURNED'
            ? "MIGO QC Reject: Dokumen <strong>{$gr->gr_number}</strong> dicatat sebagai <strong>RETURNED ke Supplier</strong>. Tidak ada stok ditambahkan."
            : "MIGO Berhasil! Dokumen <strong>{$gr->gr_number}</strong> posted (FI: POSTED_INVENTORY). Serial &amp; barcode telah digenerate otomatis dan langsung tersedia untuk Sales Order (VA01).";

        return redirect()->route('mm.migo.show', $gr)->with($gr->qc_status === 'RETURNED' ? 'warning' : 'success', $msg);
    }

    /**
     * GR from Stock Transport Order (Mov 101) — clears In-Transit, adds available at destination branch
     */
    public function storeGrSto(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'sto_id' => ['required', 'exists:stock_transport_orders,id'],
            'scanned_barcode' => ['required', 'string', 'max:60'],
            'delivery_note_ref' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $gr = DB::transaction(function () use ($data, $stock) {
                $sto = StockTransportOrder::with(['fromLocation', 'toLocation', 'items.material', 'items.batch'])
                    ->lockForUpdate()
                    ->findOrFail($data['sto_id']);

                if ($sto->status !== 'DELIVERED_IN_TRANSIT') {
                    throw new \RuntimeException("STO {$sto->sto_number} belum berstatus DELIVERED_IN_TRANSIT.");
                }

                $barcode = trim($data['scanned_barcode']);
                $matchedItem = $sto->items->first(function (StoItem $item) use ($barcode) {
                    return $item->batch && ($item->batch->barcode === $barcode || $item->batch->serial_number === $barcode);
                });

                // Also allow matching via batch in-transit if sto_item.batch_id was populated during PGI
                if (! $matchedItem) {
                    $validCodes = $sto->items->map(fn ($i) => $i->batch?->serial_number)->filter()->implode(', ');
                    throw new \RuntimeException("Barcode '{$barcode}' tidak cocok dengan pengiriman STO {$sto->sto_number}. Barcode valid: {$validCodes}");
                }

                $gr = GoodsReceipt::create([
                    'gr_number' => DocumentNumberService::next('GR', 'goods_receipts', 'gr_number'),
                    'gr_type' => 'STO',
                    'reference_id' => $sto->id,
                    'location_id' => $sto->to_location_id,
                    'delivery_note_ref' => ! empty($data['delivery_note_ref']) ? $data['delivery_note_ref'] : $sto->sto_number,
                    'qc_status' => 'PASSED',
                    'fi_status' => 'POSTED_INVENTORY',
                    'notes' => ! empty($data['notes']) ? $data['notes'] : "Diterima via scan barcode {$barcode} di {$sto->toLocation->code}",
                    'received_by' => auth()->id(),
                    'received_at' => now(),
                ]);

                // Receive all remaining items on this STO (or the scanned batch item)
                foreach ($sto->items as $item) {
                    $remaining = round($item->qty_shipped - $item->qty_received, 3);
                    if ($remaining <= 0 || ! $item->batch_id) {
                        continue;
                    }
                    // If multiple items exist, receive only the matched barcode item!
                    if ($sto->items->count() > 1 && $item->id !== $matchedItem->id) {
                        continue;
                    }

                    $altRemaining = $item->material->has_dual_uom
                        ? max(0, round(($item->alt_qty_shipped ?? 0) - ($item->alt_qty_received ?? 0), 3))
                        : null;

                    $stock->receiveFromInTransit(
                        materialId: $item->material_id,
                        batchId: $item->batch_id,
                        fromLocationId: $sto->from_location_id,
                        toLocationId: $sto->to_location_id,
                        qtyBase: $remaining,
                        qtyAlt: $altRemaining,
                        referenceType: 'GR',
                        referenceId: $gr->id,
                        notes: "GR STO {$sto->sto_number} — serial {$item->batch->serial_number} SPK ".($item->batch->spk_number ?? '-')
                    );

                    GrItem::create([
                        'gr_id' => $gr->id,
                        'sto_item_id' => $item->id,
                        'material_id' => $item->material_id,
                        'batch_id' => $item->batch_id,
                        'qty_received' => $remaining,
                        'alt_qty_received' => $altRemaining,
                        'actual_weight_gram' => $item->batch->actual_weight_gram,
                        'spk_number' => $item->batch->spk_number,
                        'qc_status' => 'PASSED',
                    ]);

                    $item->qty_received = round($item->qty_received + $remaining, 3);
                    if ($altRemaining !== null) {
                        $item->alt_qty_received = round($item->alt_qty_received + $altRemaining, 3);
                    }
                    $item->save();
                }

                $sto->load('items');
                $allDone = $sto->items->every(fn ($i) => ($i->qty_shipped - $i->qty_received) <= 0.0001);
                if ($allDone) {
                    $sto->update(['status' => 'RECEIVED']);
                    DocumentFlowService::updateDocStatus('STO', $sto->id, 'RECEIVED');
                }

                DocumentFlowService::record(
                    'STO',
                    $sto->id,
                    'GR',
                    $gr->gr_number,
                    $gr->id,
                    'RECEIVED',
                    "Cabang {$sto->toLocation->code} scan {$barcode} — In-Transit cleared, stok siap dijual di VA01!"
                );

                return $gr;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mm.migo.show', $gr)
            ->with('success', "GR STO <strong>{$gr->gr_number}</strong> berhasil! Stok In-Transit dibersihkan dan kini <strong>AVAILABLE</strong> di <strong>{$gr->location->name}</strong> dengan serial &amp; SPK asli tetap terjaga.");
    }

    /**
     * Direct Transfer Posting (Mov 311)
     */
    public function storeTransfer(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:60'],
            'from_location_id' => ['required', 'exists:locations,id'],
            'to_location_id' => ['required', 'exists:locations,id', 'different:from_location_id'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'alt_qty' => ['nullable', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            DB::transaction(function () use ($data, $stock) {
                $batch = MaterialBatch::with('material')
                    ->where('barcode', trim($data['barcode']))
                    ->orWhere('serial_number', trim($data['barcode']))
                    ->first();
                if (! $batch) {
                    throw new \RuntimeException("Barcode '{$data['barcode']}' tidak ditemukan.");
                }

                $altQty = $batch->material->has_dual_uom && isset($data['alt_qty']) && $data['alt_qty'] !== ''
                    ? (float) $data['alt_qty']
                    : null;

                $stock->transferStock(
                    materialId: $batch->material_id,
                    batchId: $batch->id,
                    fromLocationId: (int) $data['from_location_id'],
                    toLocationId: (int) $data['to_location_id'],
                    qtyBase: (float) $data['qty'],
                    qtyAlt: $altQty,
                    notes: ! empty($data['notes']) ? $data['notes'] : 'Transfer Posting MIGO (Mov 311)'
                );
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mm.migo.index', ['tab' => 'transfer'])
            ->with('success', "Transfer Posting (Mov 311) untuk barcode <strong>{$data['barcode']}</strong> berhasil diposting.");
    }

    /**
     * Goods Issue / Return to Supplier (Mov 122)
     */
    public function storeReturn(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:60'],
            'from_location_id' => ['required', 'exists:locations,id'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'alt_qty' => ['nullable', 'numeric', 'gte:0'],
            'notes' => ['required', 'string', 'max:300'],
        ]);

        try {
            DB::transaction(function () use ($data, $stock) {
                $batch = MaterialBatch::with('material')
                    ->where('barcode', trim($data['barcode']))
                    ->orWhere('serial_number', trim($data['barcode']))
                    ->first();
                if (! $batch) {
                    throw new \RuntimeException("Barcode '{$data['barcode']}' tidak ditemukan.");
                }

                $altQty = $batch->material->has_dual_uom && isset($data['alt_qty']) && $data['alt_qty'] !== ''
                    ? (float) $data['alt_qty']
                    : null;

                $stock->deductStock(
                    materialId: $batch->material_id,
                    batchId: $batch->id,
                    locationId: (int) $data['from_location_id'],
                    qtyBase: (float) $data['qty'],
                    qtyAlt: $altQty,
                    movementType: 'GI_RETURN',
                    referenceType: 'RETURN',
                    referenceId: null,
                    notes: 'Retur ke Supplier (Mov 122): '.$data['notes']
                );
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mm.migo.index', ['tab' => 'return'])
            ->with('warning', "Goods Issue / Retur Supplier (Mov 122) untuk barcode <strong>{$data['barcode']}</strong> telah dicatat dan stok dikurangi.");
    }

    public function show(GoodsReceipt $gr): View
    {
        $gr->load(['location', 'receiver', 'items.material', 'items.batch', 'items.poItem']);
        $reference = $gr->gr_type === 'PO'
            ? PurchaseOrder::with('supplier')->find($gr->reference_id)
            : StockTransportOrder::with(['fromLocation', 'toLocation'])->find($gr->reference_id);

        $barcodes = [];
        foreach ($gr->items as $item) {
            if ($item->batch) {
                $barcodes[$item->batch->id] = BarcodeService::svg($item->batch->barcode, 2, 42);
            }
        }

        $flows = DocumentFlowService::getFlow($gr->gr_type, $gr->reference_id);

        return view('mm.migo.show', compact('gr', 'reference', 'barcodes', 'flows'));
    }
}

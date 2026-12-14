<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\DeliveryItem;
use App\Models\MaterialBatch;
use App\Models\OutboundDelivery;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockTransportOrder;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OutboundDeliveryController extends Controller
{
    public function index(): View
    {
        $deliveries = OutboundDelivery::with([
            'fromLocation',
            'toLocation',
            'items.material',
            'items.batch',
            'billingInvoice',
        ])->latest()->paginate(20)->withQueryString();

        // Preload references cleanly (skip query when empty)
        $soIds = $deliveries->getCollection()->where('delivery_type', 'SO')->pluck('reference_id')->filter()->unique();
        $stoIds = $deliveries->getCollection()->where('delivery_type', 'STO')->pluck('reference_id')->filter()->unique();
        $soMap = $soIds->isNotEmpty() ? SalesOrder::with('customer')->whereIn('id', $soIds)->get()->keyBy('id') : collect();
        $stoMap = $stoIds->isNotEmpty() ? StockTransportOrder::whereIn('id', $stoIds)->get()->keyBy('id') : collect();

        // Open SOs & STOs awaiting delivery creation
        $openSos = SalesOrder::with(['customer', 'salesLocation', 'items.material'])
            ->where('status', 'OPEN')
            ->whereDoesntHave('outboundDeliveries')
            ->latest()
            ->get();

        $openStos = StockTransportOrder::with(['fromLocation', 'toLocation', 'items.material'])
            ->where('status', 'OPEN')
            ->whereDoesntHave('outboundDeliveries')
            ->latest()
            ->get();

        return view('sd.delivery.index', compact('deliveries', 'soMap', 'stoMap', 'openSos', 'openStos'));
    }

    public function createFromSo(SalesOrder $so): RedirectResponse
    {
        $so->load(['items.material', 'outboundDeliveries']);
        if ($so->outboundDeliveries->isNotEmpty()) {
            return redirect()->route('sd.delivery.show', $so->outboundDeliveries->first());
        }
        if ($so->status !== 'OPEN') {
            return back()->with('error', 'Sales Order ini sudah dikirim / selesai.');
        }

        $delivery = DB::transaction(function () use ($so) {
            $delivery = OutboundDelivery::create([
                'delivery_number' => DocumentNumberService::next('DO', 'outbound_deliveries', 'delivery_number'),
                'delivery_type' => 'SO',
                'reference_id' => $so->id,
                'from_location_id' => $so->sales_location_id,
                'to_location_id' => null,
                'delivery_date' => now()->toDateString(),
                'picking_status' => 'PENDING',
                'pgi_status' => 'PENDING',
                'notes' => "Delivery untuk {$so->so_number} — {$so->customer->name}",
                'created_by' => auth()->id(),
            ]);

            foreach ($so->items as $item) {
                DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'so_item_id' => $item->id,
                    'material_id' => $item->material_id,
                    'batch_id' => $item->batch_id,
                    'qty_required' => $item->qty,
                    'qty_picked' => 0,
                    'alt_qty_required' => $item->alt_qty,
                    'alt_qty_picked' => 0,
                ]);
            }

            DocumentFlowService::record('SO', $so->id, 'DELIVERY', $delivery->delivery_number, $delivery->id, 'PENDING', 'Outbound Delivery dibuat — menunggu Picking barcode');

            return $delivery;
        });

        return redirect()->route('sd.delivery.show', $delivery)
            ->with('success', "Outbound Delivery <strong>{$delivery->delivery_number}</strong> berhasil dibuat! Scan barcode item untuk Picking lalu klik <strong>Post Goods Issue (PGI)</strong>.");
    }

    public function createFromSto(StockTransportOrder $sto): RedirectResponse
    {
        $sto->load(['items.material', 'outboundDeliveries', 'fromLocation', 'toLocation']);
        if ($sto->outboundDeliveries->isNotEmpty()) {
            return redirect()->route('sd.delivery.show', $sto->outboundDeliveries->first());
        }
        if ($sto->status !== 'OPEN') {
            return back()->with('error', 'STO ini sudah dikirim / diterima.');
        }

        $delivery = DB::transaction(function () use ($sto) {
            $delivery = OutboundDelivery::create([
                'delivery_number' => DocumentNumberService::next('DO', 'outbound_deliveries', 'delivery_number'),
                'delivery_type' => 'STO',
                'reference_id' => $sto->id,
                'from_location_id' => $sto->from_location_id,
                'to_location_id' => $sto->to_location_id,
                'delivery_date' => now()->toDateString(),
                'picking_status' => 'PENDING',
                'pgi_status' => 'PENDING',
                'notes' => "Pengiriman STO {$sto->sto_number}: {$sto->fromLocation->code} → {$sto->toLocation->code}",
                'created_by' => auth()->id(),
            ]);

            foreach ($sto->items as $item) {
                DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'sto_item_id' => $item->id,
                    'material_id' => $item->material_id,
                    'batch_id' => $item->batch_id,
                    'qty_required' => $item->qty_requested,
                    'qty_picked' => 0,
                    'alt_qty_required' => $item->alt_qty_requested,
                    'alt_qty_picked' => 0,
                ]);
            }

            DocumentFlowService::record('STO', $sto->id, 'DELIVERY', $delivery->delivery_number, $delivery->id, 'PENDING', "Delivery STO {$sto->fromLocation->code} → {$sto->toLocation->code}");

            return $delivery;
        });

        return redirect()->route('sd.delivery.show', $delivery)
            ->with('success', "Outbound Delivery STO <strong>{$delivery->delivery_number}</strong> dibuat! Lakukan Picking scan barcode lalu <strong>PGI</strong> untuk memindahkan stok ke In-Transit.");
    }

    public function show(OutboundDelivery $delivery): View
    {
        $delivery->load([
            'fromLocation',
            'toLocation',
            'creator',
            'pgiUser',
            'items.material',
            'items.batch',
            'billingInvoice',
        ]);

        $reference = $delivery->delivery_type === 'SO'
            ? SalesOrder::with('customer')->find($delivery->reference_id)
            : StockTransportOrder::with(['fromLocation', 'toLocation'])->find($delivery->reference_id);

        // Available stock hints per item at from_location_id
        $stockHints = [];
        foreach ($delivery->items as $di) {
            $stockHints[$di->id] = StockBalance::with('batch')
                ->where('location_id', $delivery->from_location_id)
                ->where('material_id', $di->material_id)
                ->where('qty_available', '>', 0)
                ->get();
        }

        $flows = DocumentFlowService::getFlow($delivery->delivery_type, $delivery->reference_id);

        return view('sd.delivery.show', compact('delivery', 'reference', 'stockHints', 'flows'));
    }

    public function scanPick(Request $request, OutboundDelivery $delivery): RedirectResponse
    {
        if ($delivery->pgi_status === 'POSTED') {
            return back()->with('error', 'PGI sudah diposting — picking terkunci.');
        }

        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:60'],
            'pick_qty' => ['nullable', 'numeric', 'gt:0'],
        ]);

        try {
            $msg = DB::transaction(function () use ($data, $delivery) {
                $delivery->load('items.material', 'fromLocation');
                $code = trim($data['barcode']);

                $batch = MaterialBatch::with('material')
                    ->where('barcode', $code)
                    ->orWhere('serial_number', $code)
                    ->first();

                if (! $batch) {
                    throw new \RuntimeException("Barcode '{$code}' tidak ditemukan di master batch.");
                }

                $balance = StockBalance::where('batch_id', $batch->id)
                    ->where('location_id', $delivery->from_location_id)
                    ->first();

                if (! $balance || $balance->qty_available <= 0) {
                    throw new \RuntimeException("Batch '{$batch->serial_number}' tidak memiliki stok tersedia di lokasi {$delivery->fromLocation->code}!");
                }

                // Find unpicked delivery item matching material (prefer matching batch_id first)
                $targetItem = $delivery->items->first(fn ($i) => $i->material_id === $batch->material_id && $i->batch_id === $batch->id && $i->qty_picked < $i->qty_required)
                    ?? $delivery->items->first(fn ($i) => $i->material_id === $batch->material_id && $i->qty_picked < $i->qty_required);

                if (! $targetItem) {
                    throw new \RuntimeException("Material {$batch->material->code} ({$batch->serial_number}) tidak dibutuhkan atau sudah selesai di-pick pada delivery ini.");
                }

                $remainingNeed = round($targetItem->qty_required - $targetItem->qty_picked, 3);
                $reqPick = isset($data['pick_qty']) && $data['pick_qty'] !== '' ? (float) $data['pick_qty'] : $remainingNeed;
                $pickNow = min($remainingNeed, $reqPick);

                // Ensure total picked for this batch across delivery doesn't exceed available balance
                $alreadyPickedBatch = $delivery->items
                    ->where('batch_id', $batch->id)
                    ->sum('qty_picked');
                if (($alreadyPickedBatch + $pickNow) > $balance->qty_available + 0.0001) {
                    throw new \RuntimeException("Stok batch {$batch->serial_number} di {$delivery->fromLocation->code} hanya {$balance->qty_available} {$batch->material->base_uom} (kurang untuk pick {$pickNow}).");
                }

                $targetItem->batch_id = $batch->id;
                $targetItem->scanned_barcode = $batch->barcode;
                $targetItem->qty_picked = round($targetItem->qty_picked + $pickNow, 3);
                if ($batch->material->has_dual_uom && $balance->qty_available > 0 && $balance->alt_qty_available !== null) {
                    $ratio = $balance->alt_qty_available / $balance->qty_available;
                    $targetItem->alt_qty_picked = $targetItem->alt_qty_required
                        ? min($targetItem->alt_qty_required, round($targetItem->qty_picked * $ratio, 3))
                        : round($targetItem->qty_picked * $ratio, 3);
                }
                $targetItem->save();

                $delivery->load('items');
                if ($delivery->isFullyPicked()) {
                    $delivery->update(['picking_status' => 'PICKED']);
                    DocumentFlowService::updateDocStatus('DELIVERY', $delivery->id, 'PICKED');
                }

                return "Picked: <strong>{$batch->serial_number}</strong>".($batch->spk_number ? " ({$batch->spk_number})" : '')." — {$pickNow} {$batch->material->base_uom}.";
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $msg);
    }

    public function resetPicking(OutboundDelivery $delivery): RedirectResponse
    {
        if ($delivery->pgi_status === 'POSTED') {
            return back()->with('error', 'PGI sudah diposting — tidak bisa reset.');
        }

        DB::transaction(function () use ($delivery) {
            $delivery->items()->update([
                'qty_picked' => 0,
                'alt_qty_picked' => 0,
                'scanned_barcode' => null,
            ]);
            $delivery->update(['picking_status' => 'PENDING']);
            DocumentFlowService::updateDocStatus('DELIVERY', $delivery->id, 'PENDING');
        });

        return back()->with('warning', 'Picking direset. Silakan scan ulang barcode item.');
    }

    /**
     * Post Goods Issue (PGI) — Integration Point #4 (STO -> In-Transit) & #5 (SO -> Deduct Stock)
     */
    public function postGoodsIssue(OutboundDelivery $delivery, StockService $stock): RedirectResponse
    {
        try {
            DB::transaction(function () use ($delivery, $stock) {
                $delivery = OutboundDelivery::with(['items.material', 'items.batch', 'items.soItem', 'items.stoItem', 'fromLocation', 'toLocation'])
                    ->lockForUpdate()
                    ->findOrFail($delivery->id);

                if ($delivery->pgi_status === 'POSTED') {
                    throw new \RuntimeException('PGI sudah pernah diposting sebelumnya.');
                }

                if (! $delivery->isFullyPicked()) {
                    throw new \RuntimeException('Lakukan Picking scan barcode untuk seluruh item terlebih dahulu sebelum Post Goods Issue (PGI).');
                }

                if ($delivery->delivery_type === 'SO') {
                    $so = SalesOrder::lockForUpdate()->findOrFail($delivery->reference_id);
                    $serials = [];

                    foreach ($delivery->items as $item) {
                        $stock->deductStock(
                            materialId: $item->material_id,
                            batchId: $item->batch_id,
                            locationId: $delivery->from_location_id,
                            qtyBase: (float) $item->qty_picked,
                            qtyAlt: $item->material->has_dual_uom ? (float) ($item->alt_qty_picked ?: $item->alt_qty_required ?: 0) : null,
                            movementType: 'GI_SO',
                            referenceType: 'DELIVERY',
                            referenceId: $delivery->id,
                            notes: "PGI {$delivery->delivery_number} untuk {$so->so_number} (Serial: {$item->batch->serial_number}, SPK: ".($item->batch->spk_number ?? '-').')'
                        );

                        // Sync exact picked batch back to SO item for invoice traceability!
                        if ($item->soItem) {
                            $item->soItem->update(['batch_id' => $item->batch_id]);
                        }
                        $serials[] = $item->batch->serial_number;
                    }

                    $so->update(['status' => 'DELIVERED']);
                    DocumentFlowService::updateDocStatus('SO', $so->id, 'DELIVERED');
                    DocumentFlowService::record(
                        'SO',
                        $so->id,
                        'PGI',
                        $delivery->delivery_number,
                        $delivery->id,
                        'POSTED',
                        'Mov 601 — Stok terpotong otomatis di '.$delivery->fromLocation->code.' (Serial: '.implode(', ', $serials).')'
                    );
                } else {
                    // STO -> Move from source available to destination in-transit!
                    $sto = StockTransportOrder::lockForUpdate()->findOrFail($delivery->reference_id);
                    $serials = [];

                    foreach ($delivery->items as $item) {
                        $altQty = $item->material->has_dual_uom ? (float) ($item->alt_qty_picked ?: $item->alt_qty_required ?: 0) : null;
                        $stock->moveToInTransit(
                            materialId: $item->material_id,
                            batchId: $item->batch_id,
                            fromLocationId: $delivery->from_location_id,
                            toLocationId: $delivery->to_location_id,
                            qtyBase: (float) $item->qty_picked,
                            qtyAlt: $altQty,
                            referenceType: 'DELIVERY',
                            referenceId: $delivery->id,
                            notes: "PGI STO {$sto->sto_number} ({$delivery->fromLocation->code} → {$delivery->toLocation->code})"
                        );

                        if ($item->stoItem) {
                            $item->stoItem->update([
                                'batch_id' => $item->batch_id,
                                'qty_shipped' => round($item->stoItem->qty_shipped + $item->qty_picked, 3),
                                'alt_qty_shipped' => $altQty !== null ? round($item->stoItem->alt_qty_shipped + $altQty, 3) : 0,
                            ]);
                        }
                        $serials[] = $item->batch->serial_number;
                    }

                    $sto->update(['status' => 'DELIVERED_IN_TRANSIT']);
                    DocumentFlowService::updateDocStatus('STO', $sto->id, 'DELIVERED_IN_TRANSIT');
                    DocumentFlowService::record(
                        'STO',
                        $sto->id,
                        'PGI',
                        $delivery->delivery_number,
                        $delivery->id,
                        'POSTED',
                        "Mov 641 — {$delivery->fromLocation->code} dikurangi, masuk In-Transit {$delivery->toLocation->code} (".implode(', ', $serials).')'
                    );
                }

                $delivery->update([
                    'pgi_status' => 'POSTED',
                    'pgi_at' => now(),
                    'pgi_by' => auth()->id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($delivery->delivery_type === 'SO') {
            return back()->with('success', "<strong>Post Goods Issue (PGI) POSTED!</strong> Stok otomatis berkurang di MM (Mov 601) dengan traceability serial &amp; SPK. Sekarang klik <strong>Buat Billing Invoice (VF01)</strong>.");
        }

        return back()->with('success', "<strong>PGI STO POSTED!</strong> Stok berkurang dari <strong>{$delivery->fromLocation->code}</strong> dan kini tercatat sebagai <strong>In-Transit</strong> menuju <strong>{$delivery->toLocation->code}</strong> (Mov 641).");
    }
}

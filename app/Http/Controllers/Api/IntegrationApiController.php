<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\PrItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use App\Services\IntegrationCodeMapper;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IntegrationApiController extends Controller
{
    /**
     * GET /api/integration/health
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => 'PT Megah Abadi MM-SD',
            'db_driver' => config('database.default'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * GET /api/integration/snapshot (IF-01, IF-03, IF-04, IF-06, IF-08)
     */
    public function snapshot(): JsonResponse
    {
        // IF-01: Sales Orders from SD
        $salesOrders = SalesOrder::with(['customer', 'items.material', 'billingInvoice', 'salesLocation'])
            ->orderByDesc('id')
            ->get()
            ->map(function (SalesOrder $so) {
                $primaryItem = $so->items->firstWhere(fn ($it) => $it->material?->type === 'FG') ?? $so->items->first();
                $mmCode = $primaryItem?->material?->code ?? 'FG-CNC-750';
                $ppCode = IntegrationCodeMapper::toPpFi($mmCode);

                $sdStatus = $so->pp_status ?: match ($so->status) {
                    'PAID' => 'Lunas (' . ($so->billingInvoice?->invoice_number ?? 'INV') . ')',
                    'BILLED' => 'Ditagih ' . ($so->billingInvoice?->invoice_number ?? ''),
                    'DELIVERED' => 'Terkirim (PGI)',
                    default => 'Disetujui',
                };

                return [
                    'id' => $so->so_number,
                    'so_id' => $so->id,
                    'cust' => $so->customer?->name ?? 'Customer',
                    'item' => $ppCode,
                    'mm_code' => $mmCode,
                    'material_name' => $primaryItem?->material?->name ?? $mmCode,
                    'q' => (float) ($primaryItem?->qty ?? 1),
                    'due' => ($so->pp_promise_date ?? $so->order_date->copy()->addDays(14))->toDateString(),
                    'order_date' => $so->order_date->toDateString(),
                    'sd' => trim($sdStatus),
                    'status' => $so->status,
                    'pp_status' => $so->pp_status,
                    'pp_promise_date' => $so->pp_promise_date?->toDateString(),
                    'pp_spk_number' => $so->pp_spk_number,
                    'billed' => in_array($so->status, ['BILLED', 'PAID'], true) || (bool) $so->billingInvoice,
                    'location' => $so->salesLocation?->code ?? 'TOKO-PST',
                ];
            })->values();

        // IF-03: Active MM Stock Lots
        $stocks = StockBalance::with(['material', 'batch', 'location'])
            ->where('qty_available', '>', 0)
            ->orderBy('material_id')
            ->orderBy('id')
            ->get()
            ->map(function (StockBalance $sb) {
                $mat = $sb->material;
                $mmCode = $mat?->code ?? '';
                $ppCode = IntegrationCodeMapper::toPpFi($mmCode);

                return [
                    'item' => $ppCode,
                    'mm_code' => $mmCode,
                    'material_name' => $mat?->name ?? $mmCode,
                    'uom' => $mat?->base_uom ?? 'pcs',
                    'lot' => $sb->batch?->serial_number ?? ('LOT-' . $sb->batch_id),
                    'q' => round((float) $sb->qty_available, 3),
                    'alt_q' => $sb->alt_qty_available !== null ? round((float) $sb->alt_qty_available, 3) : null,
                    'uc' => (float) ($mat?->standard_cost ?? 0),
                    'location' => $sb->location?->code ?? 'WH-PUSAT',
                    'spk' => $sb->batch?->spk_number,
                ];
            })->values();

        // IF-04: Purchase Requisitions (PP_MRP, SO_SHORTAGE, LOW_STOCK)
        $prs = PurchaseRequisition::with(['items.material', 'sourceSalesOrder'])
            ->whereIn('source_type', ['PP_MRP', 'SO_SHORTAGE', 'LOW_STOCK'])
            ->orderByDesc('id')
            ->get()
            ->flatMap(function (PurchaseRequisition $pr) {
                $mappedStatus = match ($pr->status) {
                    'CONVERTED_TO_PO' => 'Terpenuhi',
                    'RELEASED' => 'Disetujui',
                    'REJECTED' => 'Ditolak',
                    default => 'Usulan',
                };

                return $pr->items->map(function (PrItem $item) use ($pr, $mappedStatus) {
                    $mmCode = $item->material?->code ?? '';

                    return [
                        'id' => $pr->pr_number,
                        'c' => IntegrationCodeMapper::toPpFi($mmCode),
                        'mm_code' => $mmCode,
                        'q' => round((float) $item->qty_requested, 3),
                        'so' => $pr->sourceSalesOrder?->so_number ?? $pr->source_type,
                        'st' => $mappedStatus,
                        'raw_status' => $pr->status,
                        'source_type' => $pr->source_type,
                    ];
                });
            })->values();

        // IF-06: Goods Receipts (PO) & Supplier Invoices for FI AP / 3-Way Match
        $grs = GoodsReceipt::with(['items.material', 'location'])
            ->where('gr_type', 'PO')
            ->where('qc_status', 'PASSED')
            ->orderByDesc('id')
            ->get();

        $poMap = PurchaseOrder::with(['items', 'supplier'])
            ->whereIn('id', $grs->pluck('reference_id')->unique())
            ->get()
            ->keyBy('id');

        $invByGr = SupplierInvoice::orderByDesc('id')->get()->groupBy('gr_id');

        $goodsReceiptsAp = $grs->map(function (GoodsReceipt $gr) use ($poMap, $invByGr) {
            $po = $poMap->get($gr->reference_id);
            $firstItem = $gr->items->first();
            $mmCode = $firstItem?->material?->code ?? '';
            $totalQty = (float) $gr->items->sum('qty_received');

            $expectedAmt = 0.0;
            foreach ($gr->items as $gi) {
                $poItem = $po?->items?->firstWhere('id', $gi->po_item_id)
                    ?? $po?->items?->firstWhere('material_id', $gi->material_id);
                $unitPrice = (float) ($poItem?->unit_price ?? $gi->material?->standard_cost ?? 0);
                $expectedAmt += (float) $gi->qty_received * $unitPrice;
            }
            if ($expectedAmt <= 0 && $po) {
                $expectedAmt = (float) $po->total_amount;
            }

            /** @var SupplierInvoice|null $supInv */
            $supInv = $invByGr->get($gr->id)?->first();

            return [
                'id' => $supInv?->invoice_number ?? $gr->gr_number,
                'invoice_id' => $supInv?->id,
                'gr_id' => $gr->id,
                'gr_number' => $gr->gr_number,
                'po' => $po?->po_number ?? ('PO-' . $gr->reference_id),
                'supplier' => $po?->supplier?->name ?? 'Supplier',
                'item' => IntegrationCodeMapper::toPpFi($mmCode),
                'mm_code' => $mmCode,
                'qty' => round($totalQty, 3),
                'exp' => round($expectedAmt, 2),
                'amt' => round((float) ($supInv?->invoiced_amount ?? $expectedAmt), 2),
                'match_status' => $supInv?->three_way_match_status ?? 'PENDING',
                'fi_ap_status' => $supInv?->fi_ap_status ?? 'PENDING',
            ];
        })->values();

        // IF-08: Billing Invoices from SD for FI AR & Revenue/HPP
        $billingInvoices = BillingInvoice::with(['salesOrder.items.material', 'customer'])
            ->orderByDesc('id')
            ->get()
            ->map(function (BillingInvoice $inv) {
                $so = $inv->salesOrder;
                $primaryItem = $so?->items?->firstWhere(fn ($it) => $it->material?->type === 'FG') ?? $so?->items?->first();
                $mmCode = $primaryItem?->material?->code ?? 'FG-CNC-750';
                $estCost = (float) ($so?->items?->sum(fn ($it) => (float) $it->qty * (float) ($it->material?->standard_cost ?? 0)) ?? 0);
                if ($estCost <= 0) {
                    $estCost = round((float) $inv->total_amount * 0.65, 2);
                }

                return [
                    'id' => $inv->invoice_number,
                    'invoice_id' => $inv->id,
                    'so' => $so?->so_number ?? ('SO-' . $inv->so_id),
                    'cust' => $inv->customer?->name ?? 'Customer',
                    'item' => IntegrationCodeMapper::toPpFi($mmCode),
                    'mm_code' => $mmCode,
                    'qty' => round((float) ($primaryItem?->qty ?? 1), 3),
                    'amt' => round((float) $inv->total_amount, 2),
                    'cost' => round($estCost, 2),
                    'due' => $inv->due_date->toDateString(),
                    'paid' => $inv->ar_status === 'PAID',
                    'ar_status' => $inv->ar_status,
                ];
            })->values();

        return response()->json([
            'ok' => true,
            'synced_at' => now()->toIso8601String(),
            'code_map' => IntegrationCodeMapper::mapTable(),
            'sales_orders' => $salesOrders,
            'stocks' => $stocks,
            'purchase_requisitions' => $prs,
            'goods_receipts_ap' => $goodsReceiptsAp,
            'billing_invoices' => $billingInvoices,
        ]);
    }

    /**
     * POST /api/integration/sales-orders/{soNumber}/pp-status (IF-02: PP -> SD)
     */
    public function updateSoPpStatus(Request $request, string $soNumber): JsonResponse
    {
        $data = $request->validate([
            'pp_status' => ['required', 'string', 'max:120'],
            'pp_promise_date' => ['nullable', 'date'],
            'pp_spk_number' => ['nullable', 'string', 'max:60'],
        ]);

        $so = SalesOrder::where('so_number', $soNumber)->first();
        if (! $so) {
            return response()->json([
                'ok' => false,
                'message' => "Sales Order {$soNumber} tidak ditemukan di SD.",
            ], 404);
        }

        $so->pp_status = $data['pp_status'];
        if (! empty($data['pp_promise_date'])) {
            $so->pp_promise_date = $data['pp_promise_date'];
        }
        if (! empty($data['pp_spk_number'])) {
            $so->pp_spk_number = $data['pp_spk_number'];
        }
        $so->save();

        $noteParts = ["PP Update: {$so->pp_status}"];
        if ($so->pp_promise_date) {
            $noteParts[] = 'Promise: ' . $so->pp_promise_date->format('d M Y');
        }
        if ($so->pp_spk_number) {
            $noteParts[] = 'SPK: ' . $so->pp_spk_number;
        }

        DocumentFlowService::record(
            'SO',
            $so->id,
            'PP_PROD',
            $so->pp_spk_number ?: $so->so_number,
            $so->id,
            'PP_SYNCED',
            implode(' · ', $noteParts)
        );

        return response()->json([
            'ok' => true,
            'so_number' => $so->so_number,
            'pp_status' => $so->pp_status,
            'pp_promise_date' => $so->pp_promise_date?->toDateString(),
            'pp_spk_number' => $so->pp_spk_number,
        ]);
    }

    /**
     * POST /api/integration/purchase-requisitions (IF-04: PP -> MM)
     */
    public function createPurchaseRequisition(Request $request): JsonResponse
    {
        $data = $request->validate([
            'so_number' => ['nullable', 'string', 'max:40'],
            'item_code' => ['required', 'string', 'max:40'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $mmCode = IntegrationCodeMapper::toMmSd($data['item_code']);
        $material = Material::where('code', $mmCode)->first();
        if (! $material) {
            return response()->json([
                'ok' => false,
                'message' => "Material {$data['item_code']} (mapped: {$mmCode}) tidak ditemukan di Master Material MM.",
            ], 404);
        }

        $so = ! empty($data['so_number'])
            ? SalesOrder::where('so_number', $data['so_number'])->first()
            : null;
        $whPusat = Location::where('code', 'WH-PUSAT')->first() ?? Location::firstOrFail();
        $requester = User::where('role', 'warehouse')->first() ?? User::first();

        $result = DB::transaction(function () use ($data, $material, $so, $whPusat, $requester) {
            // Idempotency check: avoid duplicate open PP_MRP PRs for same SO + material
            $existingPr = PurchaseRequisition::query()
                ->where('source_type', 'PP_MRP')
                ->whereIn('status', ['DRAFT', 'PENDING_APPROVAL', 'RELEASED'])
                ->when($so, fn ($q) => $q->where('source_so_id', $so->id))
                ->whereHas('items', fn ($q) => $q->where('material_id', $material->id))
                ->first();

            if ($existingPr) {
                $prItem = $existingPr->items()->where('material_id', $material->id)->first();
                if ($prItem && $existingPr->status === 'PENDING_APPROVAL') {
                    $prItem->qty_requested = round((float) $data['qty'], 3);
                    if ($material->has_dual_uom) {
                        $prItem->alt_qty_requested = round((float) $data['qty'] * 0.05, 3);
                    }
                    $prItem->save();
                }

                return [$existingPr, false];
            }

            $prNumber = DocumentNumberService::next('PR', 'purchase_requisitions', 'pr_number');
            $pr = PurchaseRequisition::create([
                'pr_number' => $prNumber,
                'source_type' => 'PP_MRP',
                'source_so_id' => $so?->id,
                'request_location_id' => $whPusat->id,
                'status' => 'PENDING_APPROVAL',
                'requested_by' => $requester?->id,
                'notes' => $data['notes'] ?? ('Usulan PR otomatis dari PP MRP' . ($so ? " untuk {$so->so_number}" : '')),
            ]);

            PrItem::create([
                'pr_id' => $pr->id,
                'material_id' => $material->id,
                'qty_requested' => round((float) $data['qty'], 3),
                'alt_qty_requested' => $material->has_dual_uom ? round((float) $data['qty'] * 0.05, 3) : null,
                'estimated_price' => (float) $material->standard_cost,
                'required_date' => now()->addDays(5)->toDateString(),
                'notes' => 'Dipicu oleh modul PP MRP (IF-04)',
            ]);

            DocumentFlowService::record(
                'PR',
                $pr->id,
                'PR',
                $pr->pr_number,
                $pr->id,
                'PENDING_APPROVAL',
                "IF-04 PP→MM: {$material->code} qty " . round((float) $data['qty'], 3) . " {$material->base_uom}"
            );

            if ($so) {
                DocumentFlowService::record(
                    'SO',
                    $so->id,
                    'PR',
                    $pr->pr_number,
                    $pr->id,
                    'PENDING_APPROVAL',
                    "IF-04 PP MRP memicu PR {$pr->pr_number} ({$material->code})"
                );
            }

            return [$pr, true];
        });

        [$pr, $created] = $result;

        return response()->json([
            'ok' => true,
            'created' => $created,
            'pr_number' => $pr->pr_number,
            'status' => $pr->status,
            'material_code' => $material->code,
            'pp_code' => IntegrationCodeMapper::toPpFi($material->code),
            'qty' => round((float) $data['qty'], 3),
        ], $created ? 201 : 200);
    }

    /**
     * POST /api/integration/goods-issue (IF-05a: PP -> MM)
     */
    public function postGoodsIssue(Request $request, StockService $stockService): JsonResponse
    {
        $data = $request->validate([
            'spk_number' => ['required', 'string', 'max:60'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_code' => ['required', 'string', 'max:40'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        $whPusat = Location::where('code', 'WH-PUSAT')->first() ?? Location::firstOrFail();
        $warehouseUser = User::where('role', 'warehouse')->first() ?? User::first();

        try {
            $result = DB::transaction(function () use ($data, $whPusat, $warehouseUser, $stockService) {
                $totalCost = 0.0;
                $movements = [];

                foreach ($data['items'] as $line) {
                    $mmCode = IntegrationCodeMapper::toMmSd($line['item_code']);
                    $material = Material::where('code', $mmCode)->first();
                    if (! $material) {
                        throw new \RuntimeException("Material {$line['item_code']} ({$mmCode}) tidak ditemukan di MM.");
                    }

                    $remaining = round((float) $line['qty'], 3);
                    $balances = StockBalance::with('batch')
                        ->where('material_id', $material->id)
                        ->where('qty_available', '>', 0)
                        ->orderByRaw('CASE WHEN location_id = ? THEN 0 ELSE 1 END', [$whPusat->id])
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $availableTotal = (float) $balances->sum('qty_available');
                    if ($availableTotal + 0.0001 < $remaining) {
                        throw new \RuntimeException(
                            "Stok MM untuk {$material->code} kurang (tersedia {$availableTotal}, butuh {$remaining})."
                        );
                    }

                    foreach ($balances as $bal) {
                        if ($remaining <= 0.0001) {
                            break;
                        }
                        $take = min((float) $bal->qty_available, $remaining);
                        $takeAlt = null;
                        if ($material->has_dual_uom && $bal->alt_qty_available !== null && (float) $bal->qty_available > 0) {
                            $ratio = (float) $bal->alt_qty_available / (float) $bal->qty_available;
                            $takeAlt = round($take * $ratio, 3);
                            $bal->alt_qty_available = max(0, round((float) $bal->alt_qty_available - $takeAlt, 3));
                        }

                        $bal->qty_available = max(0, round((float) $bal->qty_available - $take, 3));
                        $bal->save();

                        $stockService->syncBatchStatus($bal->batch_id);

                        $movNum = DocumentNumberService::next('MOV', 'stock_movements', 'movement_number');
                        StockMovement::create([
                            'movement_number' => $movNum,
                            'movement_type' => 'GI_PP',
                            'reference_type' => 'SPK',
                            'reference_id' => null,
                            'material_id' => $material->id,
                            'batch_id' => $bal->batch_id,
                            'from_location_id' => $bal->location_id,
                            'to_location_id' => null,
                            'qty_base' => $take,
                            'qty_alt' => $takeAlt,
                            'notes' => "IF-05a GI Produksi PP ({$data['spk_number']})",
                            'created_by' => $warehouseUser?->id,
                        ]);

                        $lineCost = $take * (float) $material->standard_cost;
                        $totalCost += $lineCost;
                        $movements[] = [
                            'movement_number' => $movNum,
                            'mm_code' => $material->code,
                            'pp_code' => IntegrationCodeMapper::toPpFi($material->code),
                            'lot' => $bal->batch?->serial_number,
                            'qty' => round($take, 3),
                            'unit_cost' => (float) $material->standard_cost,
                            'cost' => round($lineCost, 2),
                        ];

                        $remaining = round($remaining - $take, 3);
                    }
                }

                return [
                    'ok' => true,
                    'spk_number' => $data['spk_number'],
                    'total_cost' => round($totalCost, 2),
                    'movements' => $movements,
                ];
            });

            return response()->json($result);
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/integration/goods-receipt-fg (IF-05b: PP -> MM)
     */
    public function postGoodsReceiptFg(Request $request): JsonResponse
    {
        $data = $request->validate([
            'spk_number' => ['required', 'string', 'max:60'],
            'item_code' => ['required', 'string', 'max:40'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $mmCode = IntegrationCodeMapper::toMmSd($data['item_code']);
        $material = Material::where('code', $mmCode)->first();
        if (! $material) {
            return response()->json([
                'ok' => false,
                'message' => "Material FG {$data['item_code']} ({$mmCode}) tidak ditemukan di MM.",
            ], 404);
        }

        $whPusat = Location::where('code', 'WH-PUSAT')->first() ?? Location::firstOrFail();
        $warehouseUser = User::where('role', 'warehouse')->first() ?? User::first();

        $res = DB::transaction(function () use ($data, $material, $whPusat, $warehouseUser) {
            $serial = DocumentNumberService::nextSerial($material);
            $batch = MaterialBatch::create([
                'material_id' => $material->id,
                'serial_number' => $serial,
                'barcode' => $serial,
                'spk_number' => $data['spk_number'],
                'actual_weight_gram' => $material->standard_weight_gram > 0 ? $material->standard_weight_gram : null,
                'purity' => $material->purity,
                'received_at' => now(),
                'status' => 'ACTIVE',
            ]);

            StockBalance::create([
                'material_id' => $material->id,
                'batch_id' => $batch->id,
                'location_id' => $whPusat->id,
                'qty_available' => round((float) $data['qty'], 3),
                'qty_reserved' => 0,
                'qty_in_transit' => 0,
            ]);

            $movNum = DocumentNumberService::next('MOV', 'stock_movements', 'movement_number');
            StockMovement::create([
                'movement_number' => $movNum,
                'movement_type' => 'GR_PP_FG',
                'reference_type' => 'SPK',
                'reference_id' => null,
                'material_id' => $material->id,
                'batch_id' => $batch->id,
                'from_location_id' => null,
                'to_location_id' => $whPusat->id,
                'qty_base' => round((float) $data['qty'], 3),
                'notes' => "IF-05b GR Barang Jadi dari PP ({$data['spk_number']}) — Serial {$serial}",
                'created_by' => $warehouseUser?->id,
            ]);

            return [
                'ok' => true,
                'serial_number' => $serial,
                'barcode' => $serial,
                'spk_number' => $data['spk_number'],
                'material_code' => $material->code,
                'pp_code' => IntegrationCodeMapper::toPpFi($material->code),
                'qty' => round((float) $data['qty'], 3),
                'location' => $whPusat->code,
                'movement_number' => $movNum,
            ];
        });

        return response()->json($res, 201);
    }

    /**
     * POST /api/integration/billing-invoices/{invoiceNumber}/mark-paid (IF-08: FI -> SD)
     */
    public function markBillingInvoicePaid(Request $request, string $invoiceNumber): JsonResponse
    {
        $invoice = BillingInvoice::with('salesOrder')->where('invoice_number', $invoiceNumber)->first();
        if (! $invoice) {
            return response()->json([
                'ok' => false,
                'message' => "Billing Invoice {$invoiceNumber} tidak ditemukan di SD.",
            ], 404);
        }

        DB::transaction(function () use ($invoice) {
            if ($invoice->ar_status !== 'PAID') {
                $invoice->paid_amount = $invoice->total_amount;
                $invoice->ar_status = 'PAID';
                $invoice->paid_at = now();
                $invoice->payment_method = $invoice->payment_method ?: 'FI Bank Settlement';
                $invoice->payment_notes = trim(($invoice->payment_notes ? $invoice->payment_notes . ' | ' : '') . 'Pelunasan disinkronkan dari modul FI (IF-08)');
                $invoice->save();

                if ($invoice->salesOrder) {
                    $invoice->salesOrder->status = 'PAID';
                    $invoice->salesOrder->save();

                    DocumentFlowService::record(
                        'SO',
                        $invoice->salesOrder->id,
                        'PAYMENT',
                        $invoice->invoice_number,
                        $invoice->id,
                        'PAID',
                        'IF-08 FI→SD: Pelunasan AR diterima & diposting dari modul FI'
                    );
                }
            }
        });

        return response()->json([
            'ok' => true,
            'invoice_number' => $invoice->invoice_number,
            'ar_status' => $invoice->ar_status,
            'paid_amount' => (float) $invoice->paid_amount,
        ]);
    }

    /**
     * POST /api/integration/supplier-invoices/{invoiceId}/fi-sync (IF-06: FI -> MM)
     */
    public function syncSupplierInvoiceFi(Request $request, string $invoiceId): JsonResponse
    {
        $data = $request->validate([
            'fi_ap_status' => ['required', 'in:PENDING,POSTED_AP,PAID'],
            'match_status' => ['nullable', 'in:MATCHED,MISMATCH'],
        ]);

        // Resolve by numeric ID, supplier invoice number, GR number, or PO number
        $supInv = SupplierInvoice::query()
            ->when(ctype_digit($invoiceId), fn ($q) => $q->where('id', (int) $invoiceId))
            ->orWhere('invoice_number', $invoiceId)
            ->first();

        if (! $supInv) {
            $gr = GoodsReceipt::with('items.material')
                ->where('gr_number', $invoiceId)
                ->orWhere(function ($q) use ($invoiceId) {
                    $po = PurchaseOrder::where('po_number', $invoiceId)->first();
                    if ($po) {
                        $q->where('gr_type', 'PO')->where('reference_id', $po->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                })
                ->first();

            if (! $gr) {
                return response()->json([
                    'ok' => false,
                    'message' => "Dokumen Supplier Invoice / GR {$invoiceId} tidak ditemukan di MM.",
                ], 404);
            }

            $po = PurchaseOrder::with('items')->find($gr->reference_id);
            if (! $po) {
                return response()->json(['ok' => false, 'message' => 'PO terkait tidak ditemukan.'], 404);
            }

            $grQty = (float) $gr->items->sum('qty_received');
            $grAmount = 0.0;
            foreach ($gr->items as $gi) {
                $poItem = $po->items->firstWhere('id', $gi->po_item_id)
                    ?? $po->items->firstWhere('material_id', $gi->material_id);
                $grAmount += (float) $gi->qty_received * (float) ($poItem?->unit_price ?? $gi->material?->standard_cost ?? 0);
            }
            if ($grAmount <= 0) {
                $grAmount = (float) $po->total_amount;
            }

            $verifier = User::where('role', 'purchasing')->first() ?? User::first();
            $supInv = SupplierInvoice::create([
                'invoice_number' => DocumentNumberService::next('INV-SUP', 'supplier_invoices', 'invoice_number'),
                'supplier_invoice_no' => 'FI-SYNC-' . $gr->gr_number,
                'po_id' => $po->id,
                'gr_id' => $gr->id,
                'supplier_id' => $po->supplier_id,
                'invoice_date' => now()->toDateString(),
                'invoiced_qty' => $grQty,
                'invoiced_amount' => $grAmount,
                'po_qty' => (float) $po->items->sum('qty_ordered'),
                'po_amount' => (float) $po->total_amount,
                'gr_qty' => $grQty,
                'gr_amount' => $grAmount,
                'three_way_match_status' => $data['match_status'] ?? 'MATCHED',
                'fi_ap_status' => $data['fi_ap_status'],
                'verified_by' => $verifier?->id,
                'verified_at' => now(),
            ]);
        } else {
            if (! empty($data['match_status'])) {
                $supInv->three_way_match_status = $data['match_status'];
            }
            $supInv->fi_ap_status = $data['fi_ap_status'];
            $supInv->verified_at = $supInv->verified_at ?? now();
            $supInv->save();
        }

        if ($supInv->fi_ap_status === 'PAID' && $supInv->purchaseOrder) {
            $supInv->purchaseOrder->status = 'CLOSED';
            $supInv->purchaseOrder->save();
        }

        return response()->json([
            'ok' => true,
            'invoice_id' => $supInv->id,
            'invoice_number' => $supInv->invoice_number,
            'three_way_match_status' => $supInv->three_way_match_status,
            'fi_ap_status' => $supInv->fi_ap_status,
        ]);
    }
}

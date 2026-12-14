<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Material;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $today = now()->toDateString();
        $query = PurchaseOrder::with(['supplier', 'destinationLocation', 'purchaseRequisition', 'items.material', 'goodsReceipts', 'supplierInvoices']);

        $filter = $request->string('filter', 'all')->toString();
        if ($filter === 'open') {
            $query->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED']);
        } elseif ($filter === 'overdue') {
            $query->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])
                ->whereDate('due_date', '<', $today);
        } elseif ($filter === 'received') {
            $query->whereIn('status', ['RECEIVED', 'CLOSED']);
        }

        $orders = $query->orderByRaw("CASE WHEN status IN ('OPEN','PARTIAL_RECEIVED') AND due_date < ? THEN 0 ELSE 1 END", [$today])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $agg = DB::selectOne("
            SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN status IN ('OPEN', 'PARTIAL_RECEIVED') THEN 1 ELSE 0 END) AS total_open,
                SUM(CASE WHEN status IN ('OPEN', 'PARTIAL_RECEIVED') AND due_date < ? THEN 1 ELSE 0 END) AS total_overdue,
                SUM(CASE WHEN status IN ('RECEIVED', 'CLOSED') THEN 1 ELSE 0 END) AS total_received,
                COALESCE(SUM(CASE WHEN status IN ('OPEN', 'PARTIAL_RECEIVED') THEN total_amount ELSE 0 END), 0) AS open_value
            FROM purchase_orders
        ", [$today]);

        $stats = [
            'all' => (int) ($agg->total_all ?? 0),
            'open' => (int) ($agg->total_open ?? 0),
            'overdue' => (int) ($agg->total_overdue ?? 0),
            'received' => (int) ($agg->total_received ?? 0),
            'open_value' => (float) ($agg->open_value ?? 0),
        ];

        $releasedPrs = PurchaseRequisition::with('items.material')->where('status', 'RELEASED')->latest()->get();

        return view('mm.po.index', compact('orders', 'stats', 'filter', 'releasedPrs'));
    }

    public function create(Request $request): View
    {
        $suppliers = Supplier::orderBy('name')->get();
        $locations = Location::orderBy('id')->get();
        $materials = Material::orderBy('type')->orderBy('code')->get();
        $releasedPrs = PurchaseRequisition::with(['items.material', 'requestLocation'])
            ->where('status', 'RELEASED')
            ->latest()
            ->get();

        $selectedPr = null;
        if ($request->filled('pr_id')) {
            $selectedPr = PurchaseRequisition::with('items.material')
                ->where('status', 'RELEASED')
                ->find($request->integer('pr_id'));
        }

        return view('mm.po.create', compact('suppliers', 'locations', 'materials', 'releasedPrs', 'selectedPr'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pr_id' => ['nullable', 'exists:purchase_requisitions,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'destination_location_id' => ['required', 'exists:locations,id'],
            'order_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'exists:materials,id'],
            'items.*.qty_ordered' => ['required', 'numeric', 'gt:0'],
            'items.*.alt_qty_ordered' => ['nullable', 'numeric', 'gte:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0'],
        ]);

        $po = DB::transaction(function () use ($data) {
            $total = 0;
            foreach ($data['items'] as $row) {
                $total += ((float) $row['qty_ordered']) * ((float) $row['unit_price']);
            }

            $supplier = Supplier::findOrFail($data['supplier_id']);

            $po = PurchaseOrder::create([
                'po_number' => DocumentNumberService::next('PO', 'purchase_orders', 'po_number'),
                'pr_id' => $data['pr_id'] ?? null,
                'supplier_id' => $supplier->id,
                'destination_location_id' => $data['destination_location_id'],
                'order_date' => $data['order_date'],
                'due_date' => $data['due_date'],
                'status' => 'OPEN',
                'total_amount' => round($total, 2),
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($data['items'] as $row) {
                $mat = Material::findOrFail($row['material_id']);
                $qty = (float) $row['qty_ordered'];
                $price = (float) $row['unit_price'];
                PoItem::create([
                    'po_id' => $po->id,
                    'material_id' => $mat->id,
                    'qty_ordered' => $qty,
                    'qty_received' => 0,
                    'alt_qty_ordered' => $mat->has_dual_uom && isset($row['alt_qty_ordered']) && $row['alt_qty_ordered'] !== ''
                        ? (float) $row['alt_qty_ordered']
                        : null,
                    'alt_qty_received' => 0,
                    'unit_price' => $price,
                    'subtotal' => round($qty * $price, 2),
                ]);
            }

            DocumentFlowService::record('PO', $po->id, 'PO', $po->po_number, $po->id, 'OPEN', "Supplier: {$supplier->name} • Due: {$po->due_date->format('d M Y')}");

            if (! empty($data['pr_id'])) {
                $pr = PurchaseRequisition::find($data['pr_id']);
                if ($pr) {
                    $pr->update(['status' => 'CONVERTED_TO_PO']);
                    DocumentFlowService::updateDocStatus('PR', $pr->id, 'CONVERTED_TO_PO');
                    DocumentFlowService::record('PR', $pr->id, 'PO', $po->po_number, $po->id, 'OPEN', "Dikonversi dari {$pr->pr_number} ke {$supplier->name}");

                    if ($pr->source_so_id) {
                        DocumentFlowService::record('SO', $pr->source_so_id, 'PO', $po->po_number, $po->id, 'OPEN', "PO pemenuhan shortage via {$pr->pr_number}");
                    }
                }
            }

            return $po;
        });

        return redirect()->route('mm.po.show', $po)
            ->with('success', "Purchase Order <strong>{$po->po_number}</strong> berhasil dibuat! Kini PO masuk otomatis ke Availability Check SD (VA01) sebagai incoming stock.");
    }

    public function show(PurchaseOrder $po): View
    {
        $po->load([
            'supplier',
            'destinationLocation',
            'creator',
            'purchaseRequisition.sourceSalesOrder',
            'items.material',
            'goodsReceipts.items.batch',
            'goodsReceipts.items.material',
            'supplierInvoices.goodsReceipt',
        ]);

        $flows = DocumentFlowService::getFlow('PO', $po->id);
        if ($po->pr_id) {
            $prFlows = DocumentFlowService::getFlow('PR', $po->pr_id);
            if ($prFlows->isNotEmpty()) {
                $flows = $prFlows;
            }
        }

        return view('mm.po.show', compact('po', 'flows'));
    }

    public function cancel(PurchaseOrder $po): RedirectResponse
    {
        if ($po->status !== 'OPEN' || $po->items()->sum('qty_received') > 0) {
            return back()->with('error', 'Hanya PO berstatus OPEN tanpa penerimaan barang (GR) yang bisa dibatalkan.');
        }

        DB::transaction(function () use ($po) {
            $po->update(['status' => 'CANCELLED']);
            DocumentFlowService::updateDocStatus('PO', $po->id, 'CANCELLED');
        });

        return back()->with('warning', "PO <strong>{$po->po_number}</strong> telah dibatalkan.");
    }
}

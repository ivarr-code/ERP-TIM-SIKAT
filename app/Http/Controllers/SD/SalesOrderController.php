<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use App\Services\PricingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = SalesOrder::with([
            'customer',
            'salesLocation',
            'items.material',
            'outboundDeliveries',
            'billingInvoice',
            'triggeredRequisitions',
        ]);

        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('status', $request->status);
        }
        if ($request->filled('channel') && $request->channel !== 'ALL') {
            $query->where('channel', $request->channel);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        return view('sd.so.index', compact('orders'));
    }

    public function create(PricingService $pricing): View
    {
        $customers = Customer::with('branchLocation')->orderBy('code')->get();
        $locations = Location::orderBy('id')->get();
        $materials = Material::orderByRaw("CASE type WHEN 'FG' THEN 1 WHEN 'SC' THEN 2 ELSE 3 END")
            ->orderBy('code')
            ->get();

        $defaultLocation = auth()->user()->location ?? $locations->firstWhere('code', 'TOKO-PST') ?? $locations->first();
        $metalPrices = $pricing->getCurrentMetalPrices();

        return view('sd.so.create', compact('customers', 'locations', 'materials', 'defaultLocation', 'metalPrices'));
    }

    public function store(Request $request, PricingService $pricing, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'sales_location_id' => ['required', 'exists:locations,id'],
            'channel' => ['required', 'in:STORE,BRANCH,EVENT'],
            'order_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'allow_backorder' => ['nullable', 'boolean'],
            'auto_create_pr' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'exists:materials,id'],
            'items.*.batch_id' => ['nullable', 'exists:material_batches,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.alt_qty' => ['nullable', 'numeric', 'gte:0'],
            'items.*.weight_gram' => ['nullable', 'numeric', 'gte:0'],
        ]);

        try {
            $result = DB::transaction(function () use ($data, $pricing, $stock, $request) {
                $location = Location::findOrFail($data['sales_location_id']);
                $customer = Customer::findOrFail($data['customer_id']);

                $preparedItems = [];
                $hasShortage = false;
                $totalAmount = 0.0;

                // Track cumulative demand per material inside same SO to prevent double-selling within 1 order!
                $materialDemand = [];

                foreach ($data['items'] as $row) {
                    $material = Material::findOrFail($row['material_id']);
                    $batch = ! empty($row['batch_id']) ? MaterialBatch::find($row['batch_id']) : null;
                    $qty = round((float) $row['qty'], 3);

                    $atp = $stock->getAvailabilityCheck($material->id, $location->id);
                    $alreadyDemanded = $materialDemand[$material->id] ?? 0.0;
                    $effectiveAvail = max(0, round($atp['local_available'] - $alreadyDemanded, 3));
                    $materialDemand[$material->id] = round($alreadyDemanded + $qty, 3);

                    $shortage = max(0, round($qty - $effectiveAvail, 3));
                    if ($shortage > 0) {
                        $hasShortage = true;
                    }

                    $overrideWeight = isset($row['weight_gram']) && $row['weight_gram'] !== '' && (float) $row['weight_gram'] > 0
                        ? (float) $row['weight_gram']
                        : null;
                    $calc = $pricing->calculateMaterialPrice($material, $overrideWeight, $batch, $data['order_date']);
                    $subtotal = round($qty * $calc['unit_price'], 2);
                    $totalAmount += $subtotal;

                    $preparedItems[] = [
                        'material' => $material,
                        'batch' => $batch,
                        'qty' => $qty,
                        'alt_qty' => $material->has_dual_uom && isset($row['alt_qty']) && $row['alt_qty'] !== ''
                            ? (float) $row['alt_qty']
                            : null,
                        'calc' => $calc,
                        'subtotal' => $subtotal,
                        'available_qty_at_order' => $effectiveAvail,
                        'shortage_qty' => $shortage,
                    ];
                }

                if ($hasShortage && ! $request->boolean('allow_backorder') && ! $request->boolean('auto_create_pr')) {
                    throw new \RuntimeException('Availability Check (ATP) mendeteksi kekurangan stok di lokasi '.$location->code.'. Kurangi qty untuk mencegah double-selling, ATAU centang konfirmasi Backorder / Auto-Trigger PR ke MM.');
                }

                $autoCreatePr = $hasShortage && $request->boolean('auto_create_pr');

                $so = SalesOrder::create([
                    'so_number' => DocumentNumberService::next('SO', 'sales_orders', 'so_number'),
                    'customer_id' => $customer->id,
                    'sales_location_id' => $location->id,
                    'channel' => $data['channel'],
                    'order_date' => $data['order_date'],
                    'availability_status' => $hasShortage ? 'SHORTAGE_PR_TRIGGERED' : 'AVAILABLE',
                    'status' => 'OPEN',
                    'total_amount' => round($totalAmount, 2),
                    'notes' => $data['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                foreach ($preparedItems as $p) {
                    SoItem::create([
                        'so_id' => $so->id,
                        'material_id' => $p['material']->id,
                        'batch_id' => $p['batch']?->id,
                        'qty' => $p['qty'],
                        'alt_qty' => $p['alt_qty'],
                        'weight_gram' => $p['calc']['weight_gram'],
                        'purity' => $p['calc']['purity'],
                        'metal_price_per_gram' => $p['calc']['daily_metal_price'],
                        'making_charge' => $p['calc']['making_charge'],
                        'stone_value' => $p['calc']['stone_value'],
                        'unit_price' => $p['calc']['unit_price'],
                        'subtotal' => $p['subtotal'],
                        'available_qty_at_order' => $p['available_qty_at_order'],
                        'shortage_qty' => $p['shortage_qty'],
                    ]);
                }

                DocumentFlowService::record(
                    'SO',
                    $so->id,
                    'SO',
                    $so->so_number,
                    $so->id,
                    'OPEN',
                    "Pelanggan: {$customer->name} • Lokasi: {$location->code} • ATP: ".($hasShortage ? 'SHORTAGE (Backorder)' : 'AVAILABLE')
                );

                $createdPr = null;
                if ($autoCreatePr) {
                    $createdPr = $this->createShortagePr($so);
                }

                return ['so' => $so, 'pr' => $createdPr, 'has_shortage' => $hasShortage];
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $so = $result['so'];
        if ($result['pr']) {
            return redirect()->route('sd.so.show', $so)
                ->with('warning', "Sales Order <strong>{$so->so_number}</strong> dibuat sebagai Backorder &amp; <strong>PR Otomatis {$result['pr']->pr_number} (SO_SHORTAGE)</strong> telah dikirim ke MM untuk Approval Manager (ME54N)!");
        }

        if ($result['has_shortage']) {
            return redirect()->route('sd.so.show', $so)
                ->with('warning', "Sales Order <strong>{$so->so_number}</strong> dibuat dengan status shortage. Klik tombol <strong>'Buat PR Otomatis ke MM'</strong> atau buat STO dari Gudang Pusat.");
        }

        return redirect()->route('sd.so.show', $so)
            ->with('success', "Sales Order <strong>{$so->so_number}</strong> berhasil dibuat (ATP: AVAILABLE)! Lanjutkan ke <strong>Outbound Delivery &amp; PGI (VL01N)</strong>.");
    }

    public function show(SalesOrder $so, StockService $stock): View
    {
        $so->load([
            'customer',
            'salesLocation',
            'creator',
            'items.material',
            'items.batch',
            'outboundDeliveries.items.batch',
            'billingInvoice',
            'triggeredRequisitions.purchaseOrder',
        ]);

        $liveAtp = [];
        $allReadyNow = true;
        foreach ($so->items as $item) {
            $check = $stock->getAvailabilityCheck($item->material_id, $so->sales_location_id);
            $liveAtp[$item->id] = $check;
            if ($check['local_available'] < $item->qty - 0.0001) {
                $allReadyNow = false;
            }
        }

        $flows = DocumentFlowService::getFlow('SO', $so->id);

        return view('sd.so.show', compact('so', 'liveAtp', 'allReadyNow', 'flows'));
    }

    /**
     * One-click Integration Point #6: SO Shortage Triggers Automatic PR (SD -> MM)
     */
    public function triggerPr(SalesOrder $so): RedirectResponse
    {
        $so->load('items.material', 'triggeredRequisitions');

        if ($so->triggeredRequisitions->whereNotIn('status', ['REJECTED'])->isNotEmpty()) {
            return back()->with('warning', 'PR otomatis untuk Sales Order ini sudah pernah dibuat.');
        }

        if (! $so->hasShortage()) {
            return back()->with('error', 'Sales Order ini tidak memiliki kekurangan stok (shortage).');
        }

        $pr = DB::transaction(fn () => $this->createShortagePr($so));

        return back()->with('success', "Integrasi SD → MM aktif! <strong>PR Otomatis {$pr->pr_number}</strong> (<code>SO_SHORTAGE</code>) telah dibuat dan siap disetujui Manager di <strong>ME54N</strong>.");
    }

    protected function createShortagePr(SalesOrder $so): PurchaseRequisition
    {
        $so->loadMissing(['items.material', 'salesLocation', 'customer']);

        $pr = PurchaseRequisition::create([
            'pr_number' => DocumentNumberService::next('PR', 'purchase_requisitions', 'pr_number'),
            'source_type' => 'SO_SHORTAGE',
            'source_so_id' => $so->id,
            'request_location_id' => $so->sales_location_id,
            'status' => 'PENDING_APPROVAL',
            'requested_by' => auth()->id(),
            'notes' => "PR Otomatis dipicu dari kekurangan stok Sales Order {$so->so_number} (Customer: {$so->customer->name} @ {$so->salesLocation->code}).",
        ]);

        foreach ($so->items as $item) {
            if ($item->shortage_qty <= 0) {
                continue;
            }
            PrItem::create([
                'pr_id' => $pr->id,
                'material_id' => $item->material_id,
                'qty_requested' => $item->shortage_qty,
                'alt_qty_requested' => $item->material->has_dual_uom && $item->alt_qty
                    ? round($item->alt_qty * ($item->shortage_qty / max(1, $item->qty)), 3)
                    : null,
                'estimated_price' => $item->material->standard_cost ?: $item->unit_price,
                'required_date' => now()->addDays(5)->toDateString(),
                'notes' => "Shortage {$so->so_number} (Order: {$item->qty}, Avail: {$item->available_qty_at_order})",
            ]);
        }

        $so->update(['availability_status' => 'SHORTAGE_PR_TRIGGERED']);

        DocumentFlowService::record('PR', $pr->id, 'PR', $pr->pr_number, $pr->id, 'PENDING_APPROVAL', "Auto-trigger dari {$so->so_number} (SO_SHORTAGE)");
        DocumentFlowService::record('SO', $so->id, 'PR', $pr->pr_number, $pr->id, 'PENDING_APPROVAL', 'PR Otomatis ke MM (ME54N) untuk menutup shortage');

        return $pr;
    }
}

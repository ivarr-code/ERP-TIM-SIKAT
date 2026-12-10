<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\DocumentFlow;
use App\Models\Material;
use App\Models\OutboundDelivery;
use App\Models\PhysicalInventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransportOrder;
use App\Services\PricingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PricingService $pricing): View
    {
        $balances = StockBalance::with(['material', 'batch', 'location'])->get();

        $totalStockValue = 0.0;
        $totalInTransitQty = 0.0;
        $totalInTransitValue = 0.0;
        $totalGoldGram = 0.0;
        $totalDiamondPcs = 0.0;
        $totalDiamondCarat = 0.0;

        foreach ($balances as $b) {
            $mat = $b->material;
            $unitVal = $mat->standard_cost > 0 ? $mat->standard_cost : $pricing->calculateMaterialPrice($mat, null, $b->batch)['unit_price'];
            $totalStockValue += ($b->qty_available + $b->qty_in_transit) * $unitVal;
            $totalInTransitQty += $b->qty_in_transit;
            $totalInTransitValue += $b->qty_in_transit * $unitVal;

            if ($mat->metal_type === 'gold') {
                $weightPerUnit = $mat->base_uom === 'gram' ? 1 : ($b->batch->actual_weight_gram ?: $mat->standard_weight_gram);
                $totalGoldGram += $b->qty_available * $weightPerUnit;
            }
            if ($mat->has_dual_uom && $mat->code === 'RM-BTU-BRL') {
                $totalDiamondPcs += $b->qty_available;
                $totalDiamondCarat += (float) ($b->alt_qty_available ?? 0);
            }
        }

        $openPoCount = PurchaseOrder::whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])->count();
        $overduePos = PurchaseOrder::with(['supplier', 'destinationLocation'])
            ->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get();

        $stoInTransit = StockTransportOrder::with(['fromLocation', 'toLocation', 'items.material'])
            ->where('status', 'DELIVERED_IN_TRANSIT')
            ->get();

        $todaySales = SalesOrder::whereDate('order_date', now()->toDateString())->sum('total_amount');
        $todaySalesCount = SalesOrder::whereDate('order_date', now()->toDateString())->count();

        $arInvoices = BillingInvoice::whereIn('ar_status', ['UNPAID', 'PARTIAL'])->get();
        $totalArOutstanding = $arInvoices->sum(fn ($i) => $i->outstandingAmount());
        $totalRevenuePaid = BillingInvoice::sum('paid_amount');

        $pendingPrCount = PurchaseRequisition::where('status', 'PENDING_APPROVAL')->count();
        $pendingOpnameCount = PhysicalInventory::where('status', 'PENDING_APPROVAL')->count();
        $pendingDeliveryCount = OutboundDelivery::where('pgi_status', 'PENDING')->count();

        // Low stock materials check
        $lowStockMaterials = Material::with('stockBalances')
            ->get()
            ->map(function ($m) {
                $avail = (float) $m->stockBalances->sum('qty_available');
                $transit = (float) $m->stockBalances->sum('qty_in_transit');
                $m->total_available = $avail;
                $m->total_transit = $transit;

                return $m;
            })
            ->filter(fn ($m) => $m->min_stock > 0 && $m->total_available < $m->min_stock)
            ->values();

        $recentMovements = StockMovement::with(['material', 'batch', 'fromLocation', 'toLocation'])
            ->latest()
            ->limit(6)
            ->get();

        $recentFlows = DocumentFlow::latest()
            ->limit(8)
            ->get();

        $metalPrices = $pricing->getCurrentMetalPrices();

        return view('dashboard', compact(
            'totalStockValue',
            'totalInTransitQty',
            'totalInTransitValue',
            'totalGoldGram',
            'totalDiamondPcs',
            'totalDiamondCarat',
            'openPoCount',
            'overduePos',
            'stoInTransit',
            'todaySales',
            'todaySalesCount',
            'totalArOutstanding',
            'arInvoices',
            'totalRevenuePaid',
            'pendingPrCount',
            'pendingOpnameCount',
            'pendingDeliveryCount',
            'lowStockMaterials',
            'recentMovements',
            'recentFlows',
            'metalPrices'
        ));
    }
}

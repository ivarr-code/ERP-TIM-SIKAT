<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockOverviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockBalance::with(['material', 'batch', 'location'])
            ->where(fn ($q) => $q->where('qty_available', '>', 0)->orWhere('qty_in_transit', '>', 0)->orWhere('qty_reserved', '>', 0));

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }
        if ($request->filled('type') && in_array($request->type, ['RM', 'SC', 'FG'], true)) {
            $query->whereHas('material', fn ($m) => $m->where('type', $request->type));
        }
        if ($request->boolean('only_in_transit')) {
            $query->where('qty_in_transit', '>', 0);
        }
        if ($request->boolean('only_dual_uom')) {
            $query->whereHas('material', fn ($m) => $m->where('has_dual_uom', true));
        }
        if ($request->filled('q')) {
            $q = trim($request->string('q'));
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('material', fn ($m) => $m->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"))
                    ->orWhereHas('batch', fn ($b) => $b->where('serial_number', 'like', "%{$q}%")->orWhere('spk_number', 'like', "%{$q}%"));
            });
        }

        $balances = $query->orderBy('location_id')->orderBy('material_id')->get();
        $locations = Location::orderBy('id')->get();

        // Per-location KPI summary
        $allBalances = StockBalance::with('material')->get();
        $locationSummary = $locations->map(function ($loc) use ($allBalances) {
            $rows = $allBalances->where('location_id', $loc->id);

            return [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'type' => $loc->typeLabel(),
                'sku_count' => $rows->where('qty_available', '>', 0)->pluck('material_id')->unique()->count(),
                'in_transit_qty' => (float) $rows->sum('qty_in_transit'),
                'value' => (float) $rows->sum(fn ($r) => ($r->qty_available + $r->qty_in_transit) * $r->material->standard_cost),
            ];
        });

        $movements = StockMovement::with(['material', 'batch', 'fromLocation', 'toLocation', 'creator'])
            ->latest()
            ->limit(30)
            ->get();

        return view('mm.stock.index', compact('balances', 'locations', 'locationSummary', 'movements'));
    }
}

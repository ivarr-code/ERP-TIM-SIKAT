<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $balances = $query->orderBy('location_id')->orderBy('material_id')->paginate(25)->withQueryString();
        $locations = Location::orderBy('id')->get();

        // Single SQL aggregate query for per-location KPI summary (eliminates duplicate full table scan)
        $summaryByLoc = DB::table('stock_balances as sb')
            ->join('materials as m', 'm.id', '=', 'sb.material_id')
            ->select('sb.location_id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN sb.qty_available > 0 THEN sb.material_id END) AS sku_count')
            ->selectRaw('COALESCE(SUM(sb.qty_in_transit), 0) AS in_transit_qty')
            ->selectRaw('COALESCE(SUM((sb.qty_available + sb.qty_in_transit) * m.standard_cost), 0) AS total_value')
            ->groupBy('sb.location_id')
            ->get()
            ->keyBy('location_id');

        $locationSummary = $locations->map(function ($loc) use ($summaryByLoc) {
            $row = $summaryByLoc->get($loc->id);

            return [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'type' => $loc->typeLabel(),
                'sku_count' => (int) ($row->sku_count ?? 0),
                'in_transit_qty' => (float) ($row->in_transit_qty ?? 0),
                'value' => (float) ($row->total_value ?? 0),
            ];
        });

        $movements = StockMovement::with(['material', 'batch', 'fromLocation', 'toLocation', 'creator'])
            ->latest()
            ->limit(25)
            ->get();

        return view('mm.stock.index', compact('balances', 'locations', 'locationSummary', 'movements'));
    }
}

<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Material;
use App\Models\StockBalance;
use App\Models\StockTransportOrder;
use App\Models\StoItem;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockTransportOrderController extends Controller
{
    public function index(): View
    {
        $stos = StockTransportOrder::with([
            'fromLocation',
            'toLocation',
            'creator',
            'items.material',
            'items.batch',
            'outboundDeliveries',
            'goodsReceipts',
        ])->latest()->paginate(20)->withQueryString();

        return view('mm.sto.index', compact('stos'));
    }

    public function create(): View
    {
        $locations = Location::orderBy('id')->get();
        $stockBalances = StockBalance::with(['material', 'batch', 'location'])
            ->where('qty_available', '>', 0)
            ->orderBy('location_id')
            ->get();

        $stockMap = $stockBalances->map(fn ($sb) => [
            'location_id' => $sb->location_id,
            'material_id' => $sb->material_id,
            'material_code' => $sb->material->code,
            'material_name' => $sb->material->name,
            'base_uom' => $sb->material->base_uom,
            'alt_uom' => $sb->material->alt_uom,
            'has_dual_uom' => $sb->material->has_dual_uom,
            'batch_id' => $sb->batch_id,
            'serial_number' => $sb->batch->serial_number,
            'spk_number' => $sb->batch->spk_number,
            'qty_available' => (float) $sb->qty_available,
            'alt_qty_available' => $sb->alt_qty_available !== null ? (float) $sb->alt_qty_available : null,
        ])->values();

        return view('mm.sto.create', compact('locations', 'stockMap'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_location_id' => ['required', 'exists:locations,id'],
            'to_location_id' => ['required', 'exists:locations,id', 'different:from_location_id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'exists:materials,id'],
            'items.*.batch_id' => ['nullable', 'exists:material_batches,id'],
            'items.*.qty_requested' => ['required', 'numeric', 'gt:0'],
            'items.*.alt_qty_requested' => ['nullable', 'numeric', 'gte:0'],
        ]);

        try {
            $sto = DB::transaction(function () use ($data) {
                $fromLoc = Location::findOrFail($data['from_location_id']);
                $toLoc = Location::findOrFail($data['to_location_id']);

                $sto = StockTransportOrder::create([
                    'sto_number' => DocumentNumberService::next('STO', 'stock_transport_orders', 'sto_number'),
                    'from_location_id' => $fromLoc->id,
                    'to_location_id' => $toLoc->id,
                    'order_date' => $data['order_date'],
                    'expected_date' => $data['expected_date'] ?? now()->addDays(2)->toDateString(),
                    'status' => 'OPEN',
                    'notes' => $data['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                foreach ($data['items'] as $row) {
                    $mat = Material::findOrFail($row['material_id']);
                    $qty = (float) $row['qty_requested'];

                    // Verify availability at source location
                    $availQuery = StockBalance::where('location_id', $fromLoc->id)
                        ->where('material_id', $mat->id);
                    if (! empty($row['batch_id'])) {
                        $availQuery->where('batch_id', $row['batch_id']);
                    }
                    $avail = (float) $availQuery->sum('qty_available');
                    if ($avail < $qty - 0.0001) {
                        throw new \RuntimeException("Stok {$mat->code} di {$fromLoc->code} tidak mencukupi (tersedia: {$avail}, diminta: {$qty}).");
                    }

                    StoItem::create([
                        'sto_id' => $sto->id,
                        'material_id' => $mat->id,
                        'batch_id' => ! empty($row['batch_id']) ? (int) $row['batch_id'] : null,
                        'qty_requested' => $qty,
                        'alt_qty_requested' => $mat->has_dual_uom && isset($row['alt_qty_requested']) && $row['alt_qty_requested'] !== ''
                            ? (float) $row['alt_qty_requested']
                            : null,
                    ]);
                }

                DocumentFlowService::record(
                    'STO',
                    $sto->id,
                    'STO',
                    $sto->sto_number,
                    $sto->id,
                    'OPEN',
                    "Permintaan transfer {$fromLoc->code} → {$toLoc->code} (".count($data['items']).' item)'
                );

                return $sto;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mm.sto.show', $sto)
            ->with('success', "Stock Transport Order <strong>{$sto->sto_number}</strong> berhasil dibuat! Langkah berikutnya: proses <strong>Outbound Delivery &amp; PGI (VL01N)</strong> di SD.");
    }

    public function show(StockTransportOrder $sto): View
    {
        $sto->load([
            'fromLocation',
            'toLocation',
            'creator',
            'items.material',
            'items.batch',
            'outboundDeliveries.items.batch',
            'goodsReceipts.items.batch',
        ]);
        $flows = DocumentFlowService::getFlow('STO', $sto->id);

        return view('mm.sto.show', compact('sto', 'flows'));
    }
}

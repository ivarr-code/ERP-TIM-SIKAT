<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\StockBalance;
use App\Services\PricingService;
use App\Services\StockService;
use App\Services\TCodeRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function jumpTCode(Request $request): RedirectResponse
    {
        $code = (string) $request->input('code', '');
        $url = TCodeRegistry::resolveUrl($code);

        if ($url) {
            return redirect($url);
        }

        return back()->with('error', "T-Code '{$code}' tidak dikenali. Contoh valid: MM01, ME51N, ME54N, ME21N, ME2N, ME27, MIGO, MIRO, MI01, MMBE, XD01, VK11, VA01, VL01N, VF01.");
    }

    public function activeBarcodes(Request $request): JsonResponse
    {
        $locationId = $request->integer('location_id') ?: null;
        $materialId = $request->integer('material_id') ?: null;
        $mode = $request->string('mode', 'available')->toString();
        $q = trim($request->string('q', '')->toString());

        $query = StockBalance::with(['material', 'batch', 'location']);

        if ($mode === 'available') {
            $query->where('qty_available', '>', 0);
        } elseif ($mode === 'in_transit') {
            $query->where('qty_in_transit', '>', 0);
        } else {
            $query->where(fn ($sub) => $sub->where('qty_available', '>', 0)->orWhere('qty_in_transit', '>', 0));
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }
        if ($materialId) {
            $query->where('material_id', $materialId);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('batch', fn ($b) => $b->where('serial_number', 'like', "%{$q}%")
                    ->orWhere('barcode', 'like', "%{$q}%")
                    ->orWhere('spk_number', 'like', "%{$q}%"))
                    ->orWhereHas('material', fn ($m) => $m->where('code', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%"));
            });
        }

        $items = $query->orderBy('location_id')->limit(50)->get()->map(fn ($sb) => [
            'barcode' => $sb->batch->barcode,
            'serial_number' => $sb->batch->serial_number,
            'spk_number' => $sb->batch->spk_number,
            'batch_id' => $sb->batch_id,
            'material_id' => $sb->material_id,
            'material_code' => $sb->material->code,
            'material_name' => $sb->material->name,
            'material_type' => $sb->material->type,
            'base_uom' => $sb->material->base_uom,
            'alt_uom' => $sb->material->alt_uom,
            'has_dual_uom' => $sb->material->has_dual_uom,
            'purity' => $sb->batch->purity ?: $sb->material->purity,
            'weight_gram' => $sb->batch->actual_weight_gram ?: $sb->material->standard_weight_gram,
            'location_id' => $sb->location_id,
            'location_code' => $sb->location->code,
            'location_name' => $sb->location->name,
            'qty_available' => (float) $sb->qty_available,
            'qty_in_transit' => (float) $sb->qty_in_transit,
            'alt_qty_available' => $sb->alt_qty_available !== null ? (float) $sb->alt_qty_available : null,
            'alt_qty_in_transit' => $sb->alt_qty_in_transit !== null ? (float) $sb->alt_qty_in_transit : null,
        ]);

        return response()->json(['items' => $items]);
    }

    public function lookupBarcode(Request $request, PricingService $pricing, StockService $stock): JsonResponse
    {
        $code = trim($request->string('code', '')->toString());
        $locationId = $request->integer('location_id') ?: null;

        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Barcode kosong.'], 422);
        }

        $batch = MaterialBatch::with('material')
            ->where('barcode', $code)
            ->orWhere('serial_number', $code)
            ->first();

        if (! $batch) {
            // Also try matching by material code directly for convenience
            $material = Material::where('code', strtoupper($code))->first();
            if (! $material) {
                return response()->json(['found' => false, 'message' => "Barcode / Serial '{$code}' tidak ditemukan di master batch."], 404);
            }

            return response()->json([
                'found' => true,
                'matched_by' => 'material_code',
                'batch' => null,
                'material' => $material,
                'pricing' => $pricing->calculateMaterialPrice($material),
                'availability' => $locationId ? $stock->getAvailabilityCheck($material->id, $locationId) : null,
            ]);
        }

        $localBalance = $locationId
            ? StockBalance::where('batch_id', $batch->id)->where('location_id', $locationId)->first()
            : null;

        return response()->json([
            'found' => true,
            'matched_by' => 'batch',
            'batch' => [
                'id' => $batch->id,
                'serial_number' => $batch->serial_number,
                'barcode' => $batch->barcode,
                'spk_number' => $batch->spk_number,
                'actual_weight_gram' => $batch->actual_weight_gram,
                'actual_carat' => $batch->actual_carat,
                'purity' => $batch->purity,
                'status' => $batch->status,
            ],
            'material' => $batch->material,
            'local_balance' => $localBalance ? [
                'qty_available' => (float) $localBalance->qty_available,
                'qty_in_transit' => (float) $localBalance->qty_in_transit,
                'alt_qty_available' => $localBalance->alt_qty_available,
            ] : ['qty_available' => 0, 'qty_in_transit' => 0, 'alt_qty_available' => null],
            'pricing' => $pricing->calculateMaterialPrice($batch->material, null, $batch),
            'availability' => $locationId ? $stock->getAvailabilityCheck($batch->material_id, $locationId) : null,
        ]);
    }

    public function availabilityCheck(Request $request, StockService $stock, PricingService $pricing): JsonResponse
    {
        $materialId = $request->integer('material_id');
        $locationId = $request->integer('location_id');
        $overrideWeight = $request->filled('weight_gram') ? (float) $request->input('weight_gram') : null;
        $batchId = $request->integer('batch_id') ?: null;

        if (! $materialId || ! $locationId) {
            return response()->json(['error' => 'material_id dan location_id wajib diisi.'], 422);
        }

        $material = Material::findOrFail($materialId);
        $batch = $batchId ? MaterialBatch::find($batchId) : null;

        return response()->json([
            'availability' => $stock->getAvailabilityCheck($materialId, $locationId),
            'pricing' => $pricing->calculateMaterialPrice($material, $overrideWeight, $batch),
            'material' => [
                'id' => $material->id,
                'code' => $material->code,
                'name' => $material->name,
                'type' => $material->type,
                'base_uom' => $material->base_uom,
                'alt_uom' => $material->alt_uom,
                'has_dual_uom' => $material->has_dual_uom,
                'purity' => $material->purity,
                'metal_type' => $material->metal_type,
                'standard_weight_gram' => $material->standard_weight_gram,
                'making_charge' => $material->making_charge,
                'stone_value' => $material->stone_value,
            ],
        ]);
    }
}

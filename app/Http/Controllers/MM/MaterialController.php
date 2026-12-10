<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Supplier;
use App\Services\BarcodeService;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request, PricingService $pricing): View
    {
        $query = Material::with('stockBalances');

        if ($request->filled('type') && in_array($request->type, ['RM', 'SC', 'FG'], true)) {
            $query->where('type', $request->type);
        }
        if ($request->boolean('dual_uom')) {
            $query->where('has_dual_uom', true);
        }
        if ($request->filled('q')) {
            $q = trim($request->string('q'));
            $query->where(fn ($sub) => $sub->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
        }

        $materials = $query->orderByRaw("CASE type WHEN 'RM' THEN 1 WHEN 'SC' THEN 2 ELSE 3 END")
            ->orderBy('code')
            ->get()
            ->map(function ($m) use ($pricing) {
                $m->total_avail = (float) $m->stockBalances->sum('qty_available');
                $m->total_alt_avail = $m->has_dual_uom ? (float) $m->stockBalances->sum('alt_qty_available') : null;
                $m->total_transit = (float) $m->stockBalances->sum('qty_in_transit');
                $m->live_price = $pricing->calculateMaterialPrice($m);

                return $m;
            });

        $suppliers = Supplier::orderBy('code')->get();
        $openCreateModal = $request->boolean('create');

        return view('mm.materials.index', compact('materials', 'suppliers', 'openCreateModal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:materials,code'],
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:RM,SC,FG'],
            'category_code' => ['required', 'string', 'max:15'],
            'base_uom' => ['required', 'string', 'max:20'],
            'alt_uom' => ['nullable', 'string', 'max:20'],
            'has_dual_uom' => ['nullable', 'boolean'],
            'metal_type' => ['nullable', 'in:gold,silver'],
            'purity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'standard_weight_gram' => ['nullable', 'numeric', 'min:0'],
            'making_charge' => ['nullable', 'numeric', 'min:0'],
            'stone_value' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'standard_cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $hasDual = $request->boolean('has_dual_uom');
        $material = Material::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'type' => $data['type'],
            'category_code' => strtoupper(trim($data['category_code'])),
            'base_uom' => trim($data['base_uom']),
            'alt_uom' => $hasDual ? (! empty($data['alt_uom']) ? $data['alt_uom'] : 'karat') : null,
            'has_dual_uom' => $hasDual,
            'metal_type' => ! empty($data['metal_type']) ? $data['metal_type'] : null,
            'purity' => (int) ($data['purity'] ?? 0),
            'standard_weight_gram' => (float) ($data['standard_weight_gram'] ?? 0),
            'making_charge' => (float) ($data['making_charge'] ?? 0),
            'stone_value' => (float) ($data['stone_value'] ?? 0),
            'min_stock' => (float) ($data['min_stock'] ?? 0),
            'standard_cost' => (float) ($data['standard_cost'] ?? 0),
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('mm.materials.show', $material)
            ->with('success', "Material Master <strong>{$material->code}</strong> ({$material->name}) berhasil dibuat dan langsung aktif untuk MM &amp; SD.");
    }

    public function show(Material $material, PricingService $pricing): View
    {
        $material->load([
            'batches.supplier',
            'batches.purchaseOrder',
            'batches.stockBalances.location',
            'stockBalances.location',
            'stockMovements' => fn ($q) => $q->with(['batch', 'fromLocation', 'toLocation', 'creator'])->latest()->limit(20),
        ]);

        $priceBreakdown = $pricing->calculateMaterialPrice($material);

        $barcodes = [];
        foreach ($material->batches as $batch) {
            $barcodes[$batch->id] = BarcodeService::svg($batch->barcode, 1, 32);
        }

        return view('mm.materials.show', compact('material', 'priceBreakdown', 'barcodes'));
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category_code' => ['required', 'string', 'max:15'],
            'base_uom' => ['required', 'string', 'max:20'],
            'alt_uom' => ['nullable', 'string', 'max:20'],
            'has_dual_uom' => ['nullable', 'boolean'],
            'metal_type' => ['nullable', 'in:gold,silver'],
            'purity' => ['nullable', 'integer', 'min:0', 'max:999'],
            'standard_weight_gram' => ['nullable', 'numeric', 'min:0'],
            'making_charge' => ['nullable', 'numeric', 'min:0'],
            'stone_value' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'standard_cost' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $hasDual = $request->boolean('has_dual_uom');
        $material->update([
            'name' => trim($data['name']),
            'category_code' => strtoupper(trim($data['category_code'])),
            'base_uom' => trim($data['base_uom']),
            'alt_uom' => $hasDual ? (! empty($data['alt_uom']) ? $data['alt_uom'] : 'karat') : null,
            'has_dual_uom' => $hasDual,
            'metal_type' => ! empty($data['metal_type']) ? $data['metal_type'] : null,
            'purity' => (int) ($data['purity'] ?? 0),
            'standard_weight_gram' => (float) ($data['standard_weight_gram'] ?? 0),
            'making_charge' => (float) ($data['making_charge'] ?? 0),
            'stone_value' => (float) ($data['stone_value'] ?? 0),
            'min_stock' => (float) ($data['min_stock'] ?? 0),
            'standard_cost' => (float) ($data['standard_cost'] ?? 0),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', "Material <strong>{$material->code}</strong> berhasil diperbarui.");
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:suppliers,code'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string'],
            'lead_time_days' => ['required', 'integer', 'min:1', 'max:180'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $supplier = Supplier::create($data);

        return back()->with('success', "Supplier <strong>{$supplier->code} — {$supplier->name}</strong> berhasil ditambahkan.");
    }
}

<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MetalPrice;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MetalPriceController extends Controller
{
    public function index(PricingService $pricing): View
    {
        $current = $pricing->getCurrentMetalPrices();
        $history = MetalPrice::with('updater')
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $fgSimulation = Material::whereNotNull('metal_type')
            ->orderByRaw("CASE type WHEN 'FG' THEN 1 WHEN 'SC' THEN 2 ELSE 3 END")
            ->orderBy('code')
            ->get()
            ->map(function ($m) use ($pricing) {
                $m->calc = $pricing->calculateMaterialPrice($m);

                return $m;
            });

        return view('sd.pricing.index', compact('current', 'history', 'fgSimulation'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metal_type' => ['required', 'in:gold,silver'],
            'purity' => ['required', 'integer', 'in:999'],
            'price_per_gram' => ['required', 'numeric', 'gt:0'],
            'effective_date' => ['required', 'date'],
        ]);

        $price = MetalPrice::create([
            'metal_type' => $data['metal_type'],
            'purity' => $data['purity'],
            'price_per_gram' => round((float) $data['price_per_gram'], 2),
            'effective_date' => $data['effective_date'],
            'updated_by' => auth()->id(),
        ]);

        $label = $price->metalLabel();

        return back()->with('success', "VK11: Harga harian <strong>{$label} 999</strong> berhasil diperbarui menjadi <strong>Rp ".number_format($price->price_per_gram, 0, ',', '.').'/gram</strong> (efektif '.$price->effective_date->format('d M Y').'). Seluruh kalkulasi harga VA01 langsung terupdate!');
    }
}

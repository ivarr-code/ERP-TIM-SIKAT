<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\MetalPrice;

class PricingService
{
    /** @var array<string, float> */
    protected array $dailyPriceCache = [];

    /** @var array{gold: ?object, silver: ?object}|null */
    protected ?array $currentPricesCache = null;

    /**
     * Prime current gold & silver prices from a combined shell query to avoid redundant DB round-trips.
     */
    public function seedCurrentPrices(?float $goldPrice, ?float $silverPrice): void
    {
        $today = now()->toDateString();

        $this->currentPricesCache = [
            'gold' => $goldPrice !== null ? (object) ['price_per_gram' => $goldPrice, 'metal_type' => 'gold'] : null,
            'silver' => $silverPrice !== null ? (object) ['price_per_gram' => $silverPrice, 'metal_type' => 'silver'] : null,
        ];

        if ($goldPrice !== null) {
            $this->dailyPriceCache["gold|{$today}"] = $goldPrice;
        }
        if ($silverPrice !== null) {
            $this->dailyPriceCache["silver|{$today}"] = $silverPrice;
        }
    }

    public function getDailyMetalPrice(?string $metalType, ?string $date = null): float
    {
        if (! $metalType) {
            return 0.0;
        }

        $date = $date ?? now()->toDateString();
        $cacheKey = "{$metalType}|{$date}";

        if (array_key_exists($cacheKey, $this->dailyPriceCache)) {
            return $this->dailyPriceCache[$cacheKey];
        }

        $price = MetalPrice::query()
            ->where('metal_type', $metalType)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->value('price_per_gram');

        if ($price === null) {
            $price = MetalPrice::query()
                ->where('metal_type', $metalType)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->value('price_per_gram');
        }

        return $this->dailyPriceCache[$cacheKey] = $price !== null ? (float) $price : 0.0;
    }

    public function getCurrentMetalPrices(): array
    {
        if ($this->currentPricesCache !== null) {
            return $this->currentPricesCache;
        }

        $latest = MetalPrice::query()
            ->whereIn('metal_type', ['gold', 'silver'])
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get()
            ->unique('metal_type')
            ->keyBy('metal_type');

        $gold = $latest->get('gold');
        $silver = $latest->get('silver');
        $today = now()->toDateString();

        if ($gold) {
            $this->dailyPriceCache["gold|{$today}"] = (float) $gold->price_per_gram;
        }
        if ($silver) {
            $this->dailyPriceCache["silver|{$today}"] = (float) $silver->price_per_gram;
        }

        return $this->currentPricesCache = [
            'gold' => $gold,
            'silver' => $silver,
        ];
    }

    /**
     * Formula: unit_price = (weight_gram * (purity / 1000) * daily_metal_price_per_gram) + making_charge + stone_value
     */
    public function calculateMaterialPrice(Material $material, ?float $overrideWeight = null, ?MaterialBatch $batch = null, ?string $date = null): array
    {
        $purity = $batch && $batch->purity > 0 ? (int) $batch->purity : (int) $material->purity;
        $weight = $overrideWeight ?? ($batch && $batch->actual_weight_gram > 0 ? (float) $batch->actual_weight_gram : (float) $material->standard_weight_gram);

        // For raw metal sold/valued per gram (e.g. RM-EMS-999 with standard_weight_gram 1)
        if ($material->metal_type && $purity > 0) {
            $effectiveWeight = $weight > 0 ? $weight : ($material->base_uom === 'gram' ? 1.0 : 0.0);
            $dailyPrice = $this->getDailyMetalPrice($material->metal_type, $date);
            $metalValue = round($effectiveWeight * ($purity / 1000) * $dailyPrice, 2);
            $makingCharge = (float) $material->making_charge;
            $stoneValue = (float) $material->stone_value;
            $unitPrice = round($metalValue + $makingCharge + $stoneValue, 2);

            return [
                'is_metal_formula' => true,
                'metal_type' => $material->metal_type,
                'purity' => $purity,
                'weight_gram' => $effectiveWeight,
                'daily_metal_price' => $dailyPrice,
                'metal_value' => $metalValue,
                'making_charge' => $makingCharge,
                'stone_value' => $stoneValue,
                'unit_price' => $unitPrice,
                'formula_text' => sprintf(
                    '(%sg × %d/1000 × Rp %s) + Ongkos Rp %s + Batu Rp %s',
                    rtrim(rtrim(number_format($effectiveWeight, 3, '.', ''), '0'), '.'),
                    $purity,
                    number_format($dailyPrice, 0, ',', '.'),
                    number_format($makingCharge, 0, ',', '.'),
                    number_format($stoneValue, 0, ',', '.')
                ),
            ];
        }

        // Non-metal item (stones etc.)
        $unitPrice = (float) $material->standard_cost;

        return [
            'is_metal_formula' => false,
            'metal_type' => null,
            'purity' => 0,
            'weight_gram' => $weight,
            'daily_metal_price' => 0.0,
            'metal_value' => 0.0,
            'making_charge' => 0.0,
            'stone_value' => $unitPrice,
            'unit_price' => $unitPrice,
            'formula_text' => 'Harga standar master material (non-logam): Rp '.number_format($unitPrice, 0, ',', '.').'/'.$material->base_uom,
        ];
    }
}

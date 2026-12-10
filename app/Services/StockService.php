<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\PoItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use RuntimeException;

class StockService
{
    public function addStock(
        int $materialId,
        int $batchId,
        int $locationId,
        float $qtyBase,
        ?float $qtyAlt,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes = null,
        ?int $userId = null
    ): StockBalance {
        $balance = StockBalance::firstOrCreate(
            [
                'material_id' => $materialId,
                'batch_id' => $batchId,
                'location_id' => $locationId,
            ],
            [
                'qty_available' => 0,
                'qty_reserved' => 0,
                'qty_in_transit' => 0,
                'alt_qty_available' => $qtyAlt !== null ? 0 : null,
                'alt_qty_in_transit' => $qtyAlt !== null ? 0 : null,
            ]
        );

        $balance->qty_available = round($balance->qty_available + $qtyBase, 3);
        if ($qtyAlt !== null) {
            $balance->alt_qty_available = round(($balance->alt_qty_available ?? 0) + $qtyAlt, 3);
        }
        $balance->save();

        $this->logMovement(
            movementType: $movementType,
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: null,
            toLocationId: $locationId,
            qtyBase: $qtyBase,
            qtyAlt: $qtyAlt,
            referenceType: $referenceType,
            referenceId: $referenceId,
            notes: $notes,
            userId: $userId
        );

        return $balance;
    }

    public function deductStock(
        int $materialId,
        int $batchId,
        int $locationId,
        float $qtyBase,
        ?float $qtyAlt,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes = null,
        ?int $userId = null
    ): StockBalance {
        $balance = StockBalance::where('material_id', $materialId)
            ->where('batch_id', $batchId)
            ->where('location_id', $locationId)
            ->lockForUpdate()
            ->first();

        if (! $balance || $balance->qty_available < $qtyBase - 0.0001) {
            $available = $balance ? $balance->qty_available : 0;
            throw new RuntimeException("Stok tidak mencukupi untuk batch ID #{$batchId}. Tersedia: {$available}, dibutuhkan: {$qtyBase}.");
        }

        $balance->qty_available = max(0, round($balance->qty_available - $qtyBase, 3));
        if ($qtyAlt !== null) {
            $balance->alt_qty_available = max(0, round(($balance->alt_qty_available ?? 0) - $qtyAlt, 3));
        }
        $balance->save();

        $this->logMovement(
            movementType: $movementType,
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: $locationId,
            toLocationId: null,
            qtyBase: $qtyBase,
            qtyAlt: $qtyAlt,
            referenceType: $referenceType,
            referenceId: $referenceId,
            notes: $notes,
            userId: $userId
        );

        $this->syncBatchStatus($batchId, $movementType === 'GI_SO' ? 'SOLD' : 'DEPLETED');

        return $balance;
    }

    public function moveToInTransit(
        int $materialId,
        int $batchId,
        int $fromLocationId,
        int $toLocationId,
        float $qtyBase,
        ?float $qtyAlt,
        string $referenceType,
        int $referenceId,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        $source = StockBalance::where('material_id', $materialId)
            ->where('batch_id', $batchId)
            ->where('location_id', $fromLocationId)
            ->lockForUpdate()
            ->first();

        if (! $source || $source->qty_available < $qtyBase - 0.0001) {
            $available = $source ? $source->qty_available : 0;
            throw new RuntimeException("Stok asal tidak mencukupi untuk STO. Tersedia: {$available}, dikirim: {$qtyBase}.");
        }

        $source->qty_available = max(0, round($source->qty_available - $qtyBase, 3));
        if ($qtyAlt !== null) {
            $source->alt_qty_available = max(0, round(($source->alt_qty_available ?? 0) - $qtyAlt, 3));
        }
        $source->save();

        $dest = StockBalance::firstOrCreate(
            [
                'material_id' => $materialId,
                'batch_id' => $batchId,
                'location_id' => $toLocationId,
            ],
            [
                'qty_available' => 0,
                'qty_reserved' => 0,
                'qty_in_transit' => 0,
                'alt_qty_available' => $qtyAlt !== null ? 0 : null,
                'alt_qty_in_transit' => $qtyAlt !== null ? 0 : null,
            ]
        );

        $dest->qty_in_transit = round($dest->qty_in_transit + $qtyBase, 3);
        if ($qtyAlt !== null) {
            $dest->alt_qty_in_transit = round(($dest->alt_qty_in_transit ?? 0) + $qtyAlt, 3);
        }
        $dest->save();

        $this->logMovement(
            movementType: 'GI_STO',
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: $fromLocationId,
            toLocationId: $toLocationId,
            qtyBase: $qtyBase,
            qtyAlt: $qtyAlt,
            referenceType: $referenceType,
            referenceId: $referenceId,
            notes: $notes,
            userId: $userId
        );

        $this->syncBatchStatus($batchId);
    }

    public function receiveFromInTransit(
        int $materialId,
        int $batchId,
        int $fromLocationId,
        int $toLocationId,
        float $qtyBase,
        ?float $qtyAlt,
        string $referenceType,
        int $referenceId,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        $dest = StockBalance::where('material_id', $materialId)
            ->where('batch_id', $batchId)
            ->where('location_id', $toLocationId)
            ->lockForUpdate()
            ->first();

        if (! $dest || $dest->qty_in_transit < $qtyBase - 0.0001) {
            $transit = $dest ? $dest->qty_in_transit : 0;
            throw new RuntimeException("Qty in-transit tidak mencukupi untuk GR STO. In-transit: {$transit}, diterima: {$qtyBase}.");
        }

        $dest->qty_in_transit = max(0, round($dest->qty_in_transit - $qtyBase, 3));
        $dest->qty_available = round($dest->qty_available + $qtyBase, 3);
        if ($qtyAlt !== null) {
            $dest->alt_qty_in_transit = max(0, round(($dest->alt_qty_in_transit ?? 0) - $qtyAlt, 3));
            $dest->alt_qty_available = round(($dest->alt_qty_available ?? 0) + $qtyAlt, 3);
        }
        $dest->save();

        $this->logMovement(
            movementType: 'GR_STO',
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: $fromLocationId,
            toLocationId: $toLocationId,
            qtyBase: $qtyBase,
            qtyAlt: $qtyAlt,
            referenceType: $referenceType,
            referenceId: $referenceId,
            notes: $notes,
            userId: $userId
        );

        $this->syncBatchStatus($batchId);
    }

    public function transferStock(
        int $materialId,
        int $batchId,
        int $fromLocationId,
        int $toLocationId,
        float $qtyBase,
        ?float $qtyAlt,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        if ($fromLocationId === $toLocationId) {
            throw new RuntimeException('Lokasi asal dan lokasi tujuan tidak boleh sama.');
        }

        $source = StockBalance::where('material_id', $materialId)
            ->where('batch_id', $batchId)
            ->where('location_id', $fromLocationId)
            ->lockForUpdate()
            ->first();

        if (! $source || $source->qty_available < $qtyBase - 0.0001) {
            throw new RuntimeException('Stok asal tidak mencukupi untuk transfer posting.');
        }

        $source->qty_available = max(0, round($source->qty_available - $qtyBase, 3));
        if ($qtyAlt !== null) {
            $source->alt_qty_available = max(0, round(($source->alt_qty_available ?? 0) - $qtyAlt, 3));
        }
        $source->save();

        $dest = StockBalance::firstOrCreate(
            [
                'material_id' => $materialId,
                'batch_id' => $batchId,
                'location_id' => $toLocationId,
            ],
            [
                'qty_available' => 0,
                'qty_reserved' => 0,
                'qty_in_transit' => 0,
                'alt_qty_available' => $qtyAlt !== null ? 0 : null,
                'alt_qty_in_transit' => $qtyAlt !== null ? 0 : null,
            ]
        );
        $dest->qty_available = round($dest->qty_available + $qtyBase, 3);
        if ($qtyAlt !== null) {
            $dest->alt_qty_available = round(($dest->alt_qty_available ?? 0) + $qtyAlt, 3);
        }
        $dest->save();

        $this->logMovement(
            movementType: 'TRANSFER',
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: $fromLocationId,
            toLocationId: $toLocationId,
            qtyBase: $qtyBase,
            qtyAlt: $qtyAlt,
            referenceType: 'TRANSFER',
            referenceId: null,
            notes: $notes,
            userId: $userId
        );
    }

    public function adjustStock(
        int $materialId,
        int $batchId,
        int $locationId,
        float $newQtyBase,
        ?float $newQtyAlt,
        int $physicalInventoryId,
        ?string $notes = null,
        ?int $userId = null
    ): void {
        $balance = StockBalance::firstOrCreate(
            [
                'material_id' => $materialId,
                'batch_id' => $batchId,
                'location_id' => $locationId,
            ],
            [
                'qty_available' => 0,
                'qty_reserved' => 0,
                'qty_in_transit' => 0,
                'alt_qty_available' => $newQtyAlt !== null ? 0 : null,
                'alt_qty_in_transit' => $newQtyAlt !== null ? 0 : null,
            ]
        );

        $diff = round($newQtyBase - $balance->qty_available, 3);
        $diffAlt = $newQtyAlt !== null ? round($newQtyAlt - ($balance->alt_qty_available ?? 0), 3) : null;

        if (abs($diff) < 0.0001 && ($diffAlt === null || abs($diffAlt) < 0.0001)) {
            return;
        }

        $balance->qty_available = max(0, round($newQtyBase, 3));
        if ($newQtyAlt !== null) {
            $balance->alt_qty_available = max(0, round($newQtyAlt, 3));
        }
        $balance->save();

        $this->logMovement(
            movementType: 'OPNAME_ADJ',
            materialId: $materialId,
            batchId: $batchId,
            fromLocationId: $diff < 0 ? $locationId : null,
            toLocationId: $diff > 0 ? $locationId : null,
            qtyBase: $diff,
            qtyAlt: $diffAlt,
            referenceType: 'PHYSICAL_INVENTORY',
            referenceId: $physicalInventoryId,
            notes: $notes,
            userId: $userId
        );

        $this->syncBatchStatus($batchId);
    }

    public function logMovement(
        string $movementType,
        int $materialId,
        ?int $batchId,
        ?int $fromLocationId,
        ?int $toLocationId,
        float $qtyBase,
        ?float $qtyAlt,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes = null,
        ?int $userId = null
    ): StockMovement {
        return StockMovement::create([
            'movement_number' => DocumentNumberService::next('MOV', 'stock_movements', 'movement_number'),
            'movement_type' => $movementType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'material_id' => $materialId,
            'batch_id' => $batchId,
            'from_location_id' => $fromLocationId,
            'to_location_id' => $toLocationId,
            'qty_base' => $qtyBase,
            'qty_alt' => $qtyAlt,
            'notes' => $notes,
            'created_by' => $userId ?? auth()->id(),
        ]);
    }

    public function syncBatchStatus(int $batchId, string $emptyStatus = 'DEPLETED'): void
    {
        $batch = MaterialBatch::find($batchId);
        if (! $batch || $batch->status === 'RETURNED') {
            return;
        }

        $totals = StockBalance::where('batch_id', $batchId)
            ->selectRaw('COALESCE(SUM(qty_available),0) as avail, COALESCE(SUM(qty_in_transit),0) as transit')
            ->first();

        if ((float) $totals->avail > 0) {
            $batch->status = 'ACTIVE';
        } elseif ((float) $totals->transit > 0) {
            $batch->status = 'IN_TRANSIT';
        } else {
            $batch->status = $emptyStatus;
        }
        $batch->save();
    }

    /**
     * SAP ATP (Available-to-Promise) / Availability Check for VA01 (SD -> MM)
     */
    public function getAvailabilityCheck(int $materialId, int $locationId): array
    {
        $material = Material::findOrFail($materialId);

        $balances = StockBalance::with(['location', 'batch'])
            ->where('material_id', $materialId)
            ->where(fn ($q) => $q->where('qty_available', '>', 0)->orWhere('qty_in_transit', '>', 0))
            ->get();

        $localBalances = $balances->where('location_id', $locationId);
        $localAvailable = round((float) $localBalances->sum('qty_available'), 3);
        $localAltAvailable = $material->has_dual_uom ? round((float) $localBalances->sum('alt_qty_available'), 3) : null;
        $localInTransit = round((float) $localBalances->sum('qty_in_transit'), 3);

        $otherLocations = $balances->where('location_id', '!=', $locationId)
            ->groupBy('location_id')
            ->map(function ($group) use ($material) {
                $loc = $group->first()->location;

                return [
                    'location_id' => $loc->id,
                    'code' => $loc->code,
                    'name' => $loc->name,
                    'qty_available' => round((float) $group->sum('qty_available'), 3),
                    'qty_in_transit' => round((float) $group->sum('qty_in_transit'), 3),
                    'alt_qty_available' => $material->has_dual_uom ? round((float) $group->sum('alt_qty_available'), 3) : null,
                ];
            })
            ->values()
            ->all();

        $localBatches = $localBalances->where('qty_available', '>', 0)->map(fn ($b) => [
            'batch_id' => $b->batch_id,
            'serial_number' => $b->batch->serial_number,
            'barcode' => $b->batch->barcode,
            'spk_number' => $b->batch->spk_number,
            'actual_weight_gram' => $b->batch->actual_weight_gram,
            'purity' => $b->batch->purity,
            'qty_available' => (float) $b->qty_available,
            'alt_qty_available' => $b->alt_qty_available,
        ])->values()->all();

        $incomingPos = PoItem::with(['purchaseOrder.supplier', 'purchaseOrder.destinationLocation'])
            ->where('material_id', $materialId)
            ->whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', ['OPEN', 'PARTIAL_RECEIVED']))
            ->get()
            ->filter(fn ($item) => $item->qtyRemaining() > 0)
            ->map(fn ($item) => [
                'po_id' => $item->po_id,
                'po_number' => $item->purchaseOrder->po_number,
                'supplier' => $item->purchaseOrder->supplier->name,
                'destination' => $item->purchaseOrder->destinationLocation->code,
                'qty_incoming' => $item->qtyRemaining(),
                'due_date' => $item->purchaseOrder->due_date->format('d M Y'),
                'is_overdue' => $item->purchaseOrder->isOverdue(),
            ])
            ->values()
            ->all();

        return [
            'material_id' => $material->id,
            'material_code' => $material->code,
            'material_name' => $material->name,
            'base_uom' => $material->base_uom,
            'alt_uom' => $material->alt_uom,
            'has_dual_uom' => $material->has_dual_uom,
            'local_available' => $localAvailable,
            'local_alt_available' => $localAltAvailable,
            'local_in_transit' => $localInTransit,
            'local_batches' => $localBatches,
            'other_locations' => $otherLocations,
            'incoming_pos' => $incomingPos,
            'total_incoming_po_qty' => round(collect($incomingPos)->sum('qty_incoming'), 3),
        ];
    }
}

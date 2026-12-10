<?php

namespace App\Services;

use App\Models\Material;
use App\Models\MaterialBatch;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public static function next(string $prefix, string $table, string $column, ?string $yymm = null): string
    {
        $yymm = $yymm ?? now()->format('ym');
        $pattern = "{$prefix}-{$yymm}-%";

        $last = DB::table($table)
            ->where($column, 'like', $pattern)
            ->orderByDesc($column)
            ->value($column);

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $lastSeq = (int) end($parts);
            $seq = $lastSeq + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $yymm, $seq);
    }

    /**
     * Format: {TYPE}-{CATEGORY}-{PURITY}-{YYMM}-{SEQ4}
     * Example: FG-CNC-750-2612-0001 or RM-BTU-BRL-2612-0001
     */
    public static function nextSerial(Material $material, ?string $yymm = null): string
    {
        $yymm = $yymm ?? now()->format('ym');
        $type = strtoupper($material->type);
        $category = strtoupper($material->category_code);
        $puritySegment = $material->serialPuritySegment();
        $prefix = "{$type}-{$category}-{$puritySegment}-{$yymm}-";

        $last = MaterialBatch::query()
            ->where('serial_number', 'like', $prefix.'%')
            ->orderByDesc('serial_number')
            ->value('serial_number');

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = MaterialBatch::where('serial_number', $candidate)
                ->orWhere('barcode', $candidate)
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }
}

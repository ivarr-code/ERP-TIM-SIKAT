<?php

namespace App\Services;

class TCodeRegistry
{
    public static function all(): array
    {
        return [
            ['code' => 'MM01', 'title' => 'Create Material Master', 'subtitle' => 'Buat material RM / SC / FG baru', 'module' => 'MM', 'route' => 'mm.materials.index', 'params' => ['create' => 1]],
            ['code' => 'MM03', 'title' => 'Display Material Master', 'subtitle' => 'Daftar & spesifikasi material bersama', 'module' => 'MM', 'route' => 'mm.materials.index', 'params' => []],
            ['code' => 'ME51N', 'title' => 'Create Purchase Requisition', 'subtitle' => 'Buat PR manual / stok rendah', 'module' => 'MM', 'route' => 'mm.pr.create', 'params' => []],
            ['code' => 'ME54N', 'title' => 'Release / Approve PR', 'subtitle' => 'Persetujuan Purchase Requisition', 'module' => 'MM', 'route' => 'mm.pr.index', 'params' => ['status' => 'PENDING_APPROVAL']],
            ['code' => 'ME21N', 'title' => 'Create Purchase Order', 'subtitle' => 'Buat PO ke supplier / dari PR', 'module' => 'MM', 'route' => 'mm.po.create', 'params' => []],
            ['code' => 'ME2N', 'title' => 'Monitor PO & Overdue Alerts', 'subtitle' => 'Pantau PO terbuka & terlambat', 'module' => 'MM', 'route' => 'mm.po.index', 'params' => []],
            ['code' => 'ME27', 'title' => 'Stock Transport Order (STO)', 'subtitle' => 'Transfer antar gudang & cabang', 'module' => 'INT', 'route' => 'mm.sto.index', 'params' => []],
            ['code' => 'MIGO', 'title' => 'Goods Movement (GR / GI / Transfer)', 'subtitle' => 'GR PO, GR STO, Retur & Transfer', 'module' => 'MM', 'route' => 'mm.migo.index', 'params' => []],
            ['code' => 'MIRO', 'title' => 'Invoice Verification (3-Way Match)', 'subtitle' => 'Cocokkan PO vs GR vs Invoice', 'module' => 'MM', 'route' => 'mm.miro.index', 'params' => []],
            ['code' => 'MI01', 'title' => 'Physical Inventory (Stock Opname)', 'subtitle' => 'Hitung fisik & scan barcode', 'module' => 'MM', 'route' => 'mm.opname.index', 'params' => []],
            ['code' => 'MMBE', 'title' => 'Realtime Stock Overview', 'subtitle' => 'Stok per material, batch & in-transit', 'module' => 'MM', 'route' => 'mm.stock.index', 'params' => []],
            ['code' => 'XD01', 'title' => 'Customer Master', 'subtitle' => 'Kelola data pelanggan & termin', 'module' => 'SD', 'route' => 'sd.customers.index', 'params' => []],
            ['code' => 'VK11', 'title' => 'Pricing Condition (Harga Logam)', 'subtitle' => 'Update harga emas & perak harian', 'module' => 'SD', 'route' => 'sd.pricing.index', 'params' => []],
            ['code' => 'VA01', 'title' => 'Create Sales Order / POS Barcode', 'subtitle' => 'Buat SO + Availability Check otomatis', 'module' => 'SD', 'route' => 'sd.so.create', 'params' => []],
            ['code' => 'VA03', 'title' => 'Display Sales Orders', 'subtitle' => 'Daftar Sales Order & status', 'module' => 'SD', 'route' => 'sd.so.index', 'params' => []],
            ['code' => 'VL01N', 'title' => 'Outbound Delivery & PGI', 'subtitle' => 'Picking barcode & Post Goods Issue', 'module' => 'SD', 'route' => 'sd.delivery.index', 'params' => []],
            ['code' => 'VF01', 'title' => 'Billing Invoice & AR Status', 'subtitle' => 'Faktur, pelunasan & Document Flow', 'module' => 'SD', 'route' => 'sd.billing.index', 'params' => []],
            ['code' => 'DOCFLOW', 'title' => 'Document Flow Tracker', 'subtitle' => 'Jejak audit end-to-end MM-SD', 'module' => 'INT', 'route' => 'sd.docflow.index', 'params' => []],
            ['code' => 'HOME', 'title' => 'SAP Fiori Launchpad', 'subtitle' => 'Dashboard utama & KPI realtime', 'module' => 'ERP', 'route' => 'dashboard', 'params' => []],
        ];
    }

    public static function resolveUrl(string $input): ?string
    {
        $clean = strtoupper(trim($input));
        $clean = preg_replace('/^\/[NO]/', '', $clean) ?? $clean;
        if ($clean === 'STO') {
            $clean = 'ME27';
        }
        foreach (self::all() as $item) {
            if ($item['code'] === $clean) {
                return route($item['route'], $item['params']);
            }
        }

        return null;
    }

    public static function forFrontend(): array
    {
        return array_map(fn ($item) => [
            'code' => $item['code'],
            'title' => $item['title'],
            'subtitle' => $item['subtitle'],
            'module' => $item['module'],
            'url' => route($item['route'], $item['params']),
        ], self::all());
    }
}

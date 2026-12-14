<?php

namespace Database\Seeders;

use App\Models\BillingInvoice;
use App\Models\Customer;
use App\Models\DeliveryItem;
use App\Models\GoodsReceipt;
use App\Models\GrItem;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\MetalPrice;
use App\Models\OutboundDelivery;
use App\Models\PoItem;
use App\Models\PrItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\SoItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransportOrder;
use App\Models\StoItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DocumentFlowService;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. LOCATIONS
        $whPusat = Location::create([
            'code' => 'WH-PUSAT',
            'name' => 'Gudang Pusat',
            'type' => 'warehouse',
            'address' => 'Jl. Industri Raya No. 88, Kawasan Pergudangan Cikarang, Bekasi',
        ]);
        $tokoPusat = Location::create([
            'code' => 'TOKO-PST',
            'name' => 'Toko Pusat',
            'type' => 'store',
            'address' => 'Plaza Indonesia Lt. 1 Unit 12, Jakarta Pusat',
        ]);
        $cbgBdg = Location::create([
            'code' => 'CBG-BDG',
            'name' => 'Cabang Bandung',
            'type' => 'branch',
            'address' => 'Paris Van Java Mall GF-22, Jl. Sukajadi, Bandung',
        ]);
        $cbgJkt = Location::create([
            'code' => 'CBG-JKT',
            'name' => 'Cabang Jakarta Selatan',
            'type' => 'branch',
            'address' => 'Pondok Indah Mall 2 Lt. GF-08, Jakarta Selatan',
        ]);
        $evtExb = Location::create([
            'code' => 'EVT-EXB',
            'name' => 'Stand Event Pameran',
            'type' => 'event',
            'address' => 'JCC Senayan — Indonesia International Jewelry Fair Booth A14',
        ]);

        // 2. USERS (password: password)
        $admin = User::create([
            'name' => 'Hasbi Nadhir',
            'email' => 'admin@megahabadi.co.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'location_id' => $whPusat->id,
        ]);
        $purchasing = User::create([
            'name' => 'Fauzan Alga',
            'email' => 'purchasing@megahabadi.co.id',
            'password' => Hash::make('password'),
            'role' => 'purchasing',
            'location_id' => $whPusat->id,
        ]);
        $manager = User::create([
            'name' => 'Rani Mustika',
            'email' => 'manager@megahabadi.co.id',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'location_id' => $whPusat->id,
        ]);
        $gudang = User::create([
            'name' => 'StairwalkerPlus',
            'email' => 'gudang@megahabadi.co.id',
            'password' => Hash::make('password'),
            'role' => 'warehouse',
            'location_id' => $whPusat->id,
        ]);
        $salesBdg = User::create([
            'name' => 'Sikat',
            'email' => 'sales.bdg@megahabadi.co.id',
            'password' => Hash::make('password'),
            'role' => 'sales',
            'location_id' => $cbgBdg->id,
        ]);

        // 3. DAILY METAL PRICES (with recent history)
        MetalPrice::create(['metal_type' => 'gold', 'purity' => 999, 'price_per_gram' => 1475000, 'effective_date' => now()->subDays(5)->toDateString(), 'updated_by' => $admin->id]);
        MetalPrice::create(['metal_type' => 'gold', 'purity' => 999, 'price_per_gram' => 1488000, 'effective_date' => now()->subDays(2)->toDateString(), 'updated_by' => $manager->id]);
        MetalPrice::create(['metal_type' => 'gold', 'purity' => 999, 'price_per_gram' => 1500000, 'effective_date' => now()->toDateString(), 'updated_by' => $admin->id]);

        MetalPrice::create(['metal_type' => 'silver', 'purity' => 999, 'price_per_gram' => 21200, 'effective_date' => now()->subDays(5)->toDateString(), 'updated_by' => $admin->id]);
        MetalPrice::create(['metal_type' => 'silver', 'purity' => 999, 'price_per_gram' => 21600, 'effective_date' => now()->subDays(2)->toDateString(), 'updated_by' => $manager->id]);
        MetalPrice::create(['metal_type' => 'silver', 'purity' => 999, 'price_per_gram' => 22000, 'effective_date' => now()->toDateString(), 'updated_by' => $admin->id]);

        // 4. SUPPLIERS
        $supLogam = Supplier::create([
            'code' => 'SUP-001',
            'name' => 'PT Logam Mulia Nusantara',
            'phone' => '021-4757888',
            'email' => 'sales@logammulianusa.co.id',
            'address' => 'Jl. Pemuda No. 1, Pulogadung, Jakarta Timur',
            'lead_time_days' => 5,
        ]);
        $supPermata = Supplier::create([
            'code' => 'SUP-002',
            'name' => 'CV Permata Agung Gemstones',
            'phone' => '031-5342910',
            'email' => 'order@permataagung.co.id',
            'address' => 'Jl. Tunjungan No. 45, Surabaya',
            'lead_time_days' => 7,
        ]);
        $supRangka = Supplier::create([
            'code' => 'SUP-003',
            'name' => 'PT Karya Rangka Presisi',
            'phone' => '022-4231150',
            'email' => 'purchasing@karyarangka.co.id',
            'address' => 'Jl. Soekarno Hatta No. 312, Bandung',
            'lead_time_days' => 4,
        ]);

        // 5. CUSTOMERS
        $custWalkin = Customer::create([
            'code' => 'CUST-001',
            'name' => 'Walk-in Customer Toko Pusat',
            'type' => 'RETAIL',
            'phone' => '-',
            'email' => null,
            'address' => 'Transaksi Ritel Langsung - Toko Pusat',
            'branch_location_id' => $tokoPusat->id,
            'payment_term_days' => 0,
        ]);
        $custAura = Customer::create([
            'code' => 'CUST-002',
            'name' => 'Butik Aura Jewels',
            'type' => 'BOUTIQUE',
            'phone' => '022-2039481',
            'email' => 'finance@aurajewels.id',
            'address' => 'Jl. Ir. H. Juanda (Dago) No. 119, Bandung',
            'branch_location_id' => $cbgBdg->id,
            'payment_term_days' => 14,
        ]);
        $custNadia = Customer::create([
            'code' => 'CUST-003',
            'name' => 'Ibu Nadia Kusuma',
            'type' => 'VIP',
            'phone' => '0812-8899-4411',
            'email' => 'nadia.kusuma@email.com',
            'address' => 'Jl. Teuku Umar No. 28, Menteng, Jakarta Pusat',
            'branch_location_id' => $tokoPusat->id,
            'payment_term_days' => 0,
        ]);
        $custPesona = Customer::create([
            'code' => 'CUST-004',
            'name' => 'PT Pesona Galeri Nusantara',
            'type' => 'CORPORATE',
            'phone' => '021-7501122',
            'email' => 'ap@pesonagaleri.co.id',
            'address' => 'Menara Sudirman Lt. 15, Jakarta Selatan',
            'branch_location_id' => $cbgJkt->id,
            'payment_term_days' => 30,
        ]);

        // 6. MATERIALS (10 items — Shared Master MM & SD)
        $rmEms = Material::create([
            'code' => 'RM-EMS-999',
            'name' => 'Emas Batangan 24K',
            'type' => 'RM',
            'category_code' => 'EMS',
            'base_uom' => 'gram',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 999,
            'standard_weight_gram' => 1.000,
            'making_charge' => 0,
            'stone_value' => 0,
            'min_stock' => 100,
            'standard_cost' => 1480000,
            'description' => 'Logam mulia emas murni kadar 999.9 (24K) bersertifikat untuk bahan baku produksi.',
        ]);
        $rmPrk = Material::create([
            'code' => 'RM-PRK-999',
            'name' => 'Perak Granul 999',
            'type' => 'RM',
            'category_code' => 'PRK',
            'base_uom' => 'gram',
            'has_dual_uom' => false,
            'metal_type' => 'silver',
            'purity' => 999,
            'standard_weight_gram' => 1.000,
            'making_charge' => 0,
            'stone_value' => 0,
            'min_stock' => 500,
            'standard_cost' => 21000,
            'description' => 'Butiran perak murni kadar 999 untuk casting perhiasan sterling silver.',
        ]);
        $rmBrl = Material::create([
            'code' => 'RM-BTU-BRL',
            'name' => 'Batu Berlian Round Cut',
            'type' => 'RM',
            'category_code' => 'BTU',
            'base_uom' => 'butir',
            'alt_uom' => 'karat',
            'has_dual_uom' => true,
            'metal_type' => null,
            'purity' => 0,
            'standard_weight_gram' => 0.064,
            'making_charge' => 0,
            'stone_value' => 1750000,
            'min_stock' => 20,
            'standard_cost' => 1750000,
            'description' => 'Berlian alami round brilliant cut VVS1/F (~0.32 ct/butir), Dual UOM butir & karat.',
        ]);
        $rmZrc = Material::create([
            'code' => 'RM-BTU-ZRC',
            'name' => 'Batu Zirkon Putih AAA',
            'type' => 'RM',
            'category_code' => 'BTU',
            'base_uom' => 'butir',
            'alt_uom' => 'karat',
            'has_dual_uom' => true,
            'metal_type' => null,
            'purity' => 0,
            'standard_weight_gram' => 0.050,
            'making_charge' => 0,
            'stone_value' => 150000,
            'min_stock' => 50,
            'standard_cost' => 150000,
            'description' => 'Cubic zirconia grade AAA warna putih jernih (~0.25 ct/butir), Dual UOM butir & karat.',
        ]);
        $scRng = Material::create([
            'code' => 'SC-RNG-750',
            'name' => 'Rangka Cincin 18K',
            'type' => 'SC',
            'category_code' => 'RNG',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 750,
            'standard_weight_gram' => 3.500,
            'making_charge' => 350000,
            'stone_value' => 0,
            'min_stock' => 10,
            'standard_cost' => 4250000,
            'description' => 'Komponen rangka cincin solitaire emas 18K (750) siap pasang mata.',
        ]);
        $scKai = Material::create([
            'code' => 'SC-KAI-750',
            'name' => 'Pengait Kalung 18K',
            'type' => 'SC',
            'category_code' => 'KAI',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 750,
            'standard_weight_gram' => 1.200,
            'making_charge' => 120000,
            'stone_value' => 0,
            'min_stock' => 20,
            'standard_cost' => 1450000,
            'description' => 'Lobster clasp pengait kalung emas 18K (750) presisi tinggi.',
        ]);
        $fgCnc = Material::create([
            'code' => 'FG-CNC-750',
            'name' => 'Cincin Berlian Solitaire 18K',
            'type' => 'FG',
            'category_code' => 'CNC',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 750,
            'standard_weight_gram' => 4.500,
            'making_charge' => 850000,
            'stone_value' => 3500000,
            'min_stock' => 3,
            'standard_cost' => 8650000,
            'description' => 'Cincin emas kuning 18K (750) bertahta berlian solitaire round cut VVS1.',
        ]);
        $fgKlg = Material::create([
            'code' => 'FG-KLG-750',
            'name' => 'Kalung Rantai Italia 18K',
            'type' => 'FG',
            'category_code' => 'KLG',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 750,
            'standard_weight_gram' => 8.200,
            'making_charge' => 1100000,
            'stone_value' => 0,
            'min_stock' => 4,
            'standard_cost' => 9800000,
            'description' => 'Kalung rantai Italia 45cm emas 18K (750) finishing mirror polish.',
        ]);
        $fgGlg = Material::create([
            'code' => 'FG-GLG-700',
            'name' => 'Gelang Bangle Klasik 16K',
            'type' => 'FG',
            'category_code' => 'GLG',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'gold',
            'purity' => 700,
            'standard_weight_gram' => 10.000,
            'making_charge' => 950000,
            'stone_value' => 0,
            'min_stock' => 3,
            'standard_cost' => 10900000,
            'description' => 'Gelang bangle klasik emas 16K (700) dengan kunci pengaman ganda.',
        ]);
        $fgAnt = Material::create([
            'code' => 'FG-ANT-925',
            'name' => 'Anting Perak Zirkon 925',
            'type' => 'FG',
            'category_code' => 'ANT',
            'base_uom' => 'pcs',
            'has_dual_uom' => false,
            'metal_type' => 'silver',
            'purity' => 925,
            'standard_weight_gram' => 5.000,
            'making_charge' => 250000,
            'stone_value' => 300000,
            'min_stock' => 8,
            'standard_cost' => 510000,
            'description' => 'Anting perak sterling 925 lapis rhodium dengan zirkon putih AAA.',
        ]);

        // 7. RECEIVED HISTORICAL PO (for RM-EMS-999 traceability + instant MIRO 3-way match test)
        $poEms = PurchaseOrder::create([
            'po_number' => 'PO-2612-0001',
            'supplier_id' => $supLogam->id,
            'destination_location_id' => $whPusat->id,
            'order_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->subDays(5)->toDateString(),
            'status' => 'RECEIVED',
            'total_amount' => 250 * 1480000,
            'notes' => 'Pengadaan stok emas batangan 24K periode Desember 2026 (siap diverifikasi MIRO).',
            'created_by' => $purchasing->id,
        ]);
        $poEmsItem = PoItem::create([
            'po_id' => $poEms->id,
            'material_id' => $rmEms->id,
            'qty_ordered' => 250,
            'qty_received' => 250,
            'unit_price' => 1480000,
            'subtotal' => 250 * 1480000,
        ]);

        // 8. INITIAL BATCHES (exact serial numbers per specification)
        $batchEms = MaterialBatch::create([
            'material_id' => $rmEms->id,
            'serial_number' => 'RM-EMS-999-2612-0001',
            'barcode' => 'RM-EMS-999-2612-0001',
            'po_id' => $poEms->id,
            'supplier_id' => $supLogam->id,
            'actual_weight_gram' => 250.000,
            'purity' => 999,
            'received_at' => now()->subDays(6),
            'status' => 'ACTIVE',
        ]);
        $batchBrl = MaterialBatch::create([
            'material_id' => $rmBrl->id,
            'serial_number' => 'RM-BTU-BRL-2612-0001',
            'barcode' => 'RM-BTU-BRL-2612-0001',
            'supplier_id' => $supPermata->id,
            'actual_weight_gram' => 2.560,
            'actual_carat' => 12.800,
            'purity' => 0,
            'received_at' => now()->subDays(8),
            'status' => 'ACTIVE',
        ]);
        $batchPrk = MaterialBatch::create([
            'material_id' => $rmPrk->id,
            'serial_number' => 'RM-PRK-999-2612-0001',
            'barcode' => 'RM-PRK-999-2612-0001',
            'supplier_id' => $supLogam->id,
            'actual_weight_gram' => 800.000,
            'purity' => 999,
            'received_at' => now()->subDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchZrc = MaterialBatch::create([
            'material_id' => $rmZrc->id,
            'serial_number' => 'RM-BTU-ZRC-2612-0001',
            'barcode' => 'RM-BTU-ZRC-2612-0001',
            'supplier_id' => $supPermata->id,
            'actual_weight_gram' => 10.000,
            'actual_carat' => 10.000,
            'purity' => 0,
            'received_at' => now()->subDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchCnc = MaterialBatch::create([
            'material_id' => $fgCnc->id,
            'serial_number' => 'FG-CNC-750-2612-0001',
            'barcode' => 'FG-CNC-750-2612-0001',
            'spk_number' => 'SPK-2026-0101',
            'actual_weight_gram' => 4.500,
            'purity' => 750,
            'received_at' => now()->subDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchKlg = MaterialBatch::create([
            'material_id' => $fgKlg->id,
            'serial_number' => 'FG-KLG-750-2612-0001',
            'barcode' => 'FG-KLG-750-2612-0001',
            'spk_number' => 'SPK-2026-0102',
            'actual_weight_gram' => 8.200,
            'purity' => 750,
            'received_at' => now()->subDays(7),
            'status' => 'ACTIVE',
        ]);
        $batchGlg = MaterialBatch::create([
            'material_id' => $fgGlg->id,
            'serial_number' => 'FG-GLG-700-2612-0001',
            'barcode' => 'FG-GLG-700-2612-0001',
            'spk_number' => 'SPK-2026-0103',
            'actual_weight_gram' => 10.000,
            'purity' => 700,
            'received_at' => now()->subDays(6),
            'status' => 'ACTIVE',
        ]);
        $batchAnt = MaterialBatch::create([
            'material_id' => $fgAnt->id,
            'serial_number' => 'FG-ANT-925-2612-0001',
            'barcode' => 'FG-ANT-925-2612-0001',
            'spk_number' => 'SPK-2026-0104',
            'actual_weight_gram' => 5.000,
            'purity' => 925,
            'received_at' => now()->subDays(5),
            'status' => 'ACTIVE',
        ]);

        // GR for received PO-2612-0001 (so MIRO can be demonstrated immediately!)
        $grEms = GoodsReceipt::create([
            'gr_number' => 'GR-2612-0001',
            'gr_type' => 'PO',
            'reference_id' => $poEms->id,
            'location_id' => $whPusat->id,
            'delivery_note_ref' => 'SJ-LMN-2026-8841',
            'qc_status' => 'PASSED',
            'fi_status' => 'POSTED_INVENTORY',
            'notes' => 'Lolos uji kadar XRF 999.9, siap verifikasi invoice MIRO.',
            'received_by' => $gudang->id,
            'received_at' => now()->subDays(6),
        ]);
        GrItem::create([
            'gr_id' => $grEms->id,
            'po_item_id' => $poEmsItem->id,
            'material_id' => $rmEms->id,
            'batch_id' => $batchEms->id,
            'qty_received' => 250,
            'actual_weight_gram' => 250.000,
            'qc_status' => 'PASSED',
        ]);
        DocumentFlowService::record('PO', $poEms->id, 'PO', $poEms->po_number, $poEms->id, 'RECEIVED', 'PO Emas Batangan 24K (250 g)');
        DocumentFlowService::record('PO', $poEms->id, 'GR', $grEms->gr_number, $grEms->id, 'POSTED_INVENTORY', 'Diterima 250 g — Batch RM-EMS-999-2612-0001');

        // 9. STOCK BALANCES (exact numbers from specification)
        // RM-EMS-999-2612-0001: 250 g at WH-PUSAT
        StockBalance::create(['material_id' => $rmEms->id, 'batch_id' => $batchEms->id, 'location_id' => $whPusat->id, 'qty_available' => 250]);
        // RM-BTU-BRL-2612-0001: 40 butir / 12.80 karat at WH-PUSAT
        StockBalance::create(['material_id' => $rmBrl->id, 'batch_id' => $batchBrl->id, 'location_id' => $whPusat->id, 'qty_available' => 40, 'alt_qty_available' => 12.800]);
        // RM-PRK-999-2612-0001: 800 g at WH-PUSAT (PP BOM interoperability)
        StockBalance::create(['material_id' => $rmPrk->id, 'batch_id' => $batchPrk->id, 'location_id' => $whPusat->id, 'qty_available' => 800]);
        // RM-BTU-ZRC-2612-0001: 200 butir / 10.00 karat at WH-PUSAT (PP BOM interoperability)
        StockBalance::create(['material_id' => $rmZrc->id, 'batch_id' => $batchZrc->id, 'location_id' => $whPusat->id, 'qty_available' => 200, 'alt_qty_available' => 10.000]);
        // FG-CNC-750-2612-0001 (SPK-2026-0101): 3 pcs at WH-PUSAT, 2 pcs at TOKO-PST, 0 pcs avail + 1 pc IN TRANSIT at CBG-BDG
        StockBalance::create(['material_id' => $fgCnc->id, 'batch_id' => $batchCnc->id, 'location_id' => $whPusat->id, 'qty_available' => 3]);
        StockBalance::create(['material_id' => $fgCnc->id, 'batch_id' => $batchCnc->id, 'location_id' => $tokoPusat->id, 'qty_available' => 2]);
        StockBalance::create(['material_id' => $fgCnc->id, 'batch_id' => $batchCnc->id, 'location_id' => $cbgBdg->id, 'qty_available' => 0, 'qty_in_transit' => 1]);
        // FG-KLG-750-2612-0001 (SPK-2026-0102): 5 pcs at WH-PUSAT, 2 pcs at CBG-BDG
        StockBalance::create(['material_id' => $fgKlg->id, 'batch_id' => $batchKlg->id, 'location_id' => $whPusat->id, 'qty_available' => 5]);
        StockBalance::create(['material_id' => $fgKlg->id, 'batch_id' => $batchKlg->id, 'location_id' => $cbgBdg->id, 'qty_available' => 2]);
        // FG-GLG-700-2612-0001 (SPK-2026-0103): 4 pcs at WH-PUSAT, 1 pc at EVT-EXB
        StockBalance::create(['material_id' => $fgGlg->id, 'batch_id' => $batchGlg->id, 'location_id' => $whPusat->id, 'qty_available' => 4]);
        StockBalance::create(['material_id' => $fgGlg->id, 'batch_id' => $batchGlg->id, 'location_id' => $evtExb->id, 'qty_available' => 1]);
        // FG-ANT-925-2612-0001 (SPK-2026-0104): 10 pcs at TOKO-PST, 5 pcs at CBG-JKT
        StockBalance::create(['material_id' => $fgAnt->id, 'batch_id' => $batchAnt->id, 'location_id' => $tokoPusat->id, 'qty_available' => 10]);
        StockBalance::create(['material_id' => $fgAnt->id, 'batch_id' => $batchAnt->id, 'location_id' => $cbgJkt->id, 'qty_available' => 5]);

        // Initial Stock Movements log
        $movSeq = 1;
        $logInit = function (string $type, int $matId, int $batchId, ?int $from, ?int $to, float $qty, ?float $alt, ?string $refType, ?int $refId, string $notes, int $userId) use (&$movSeq) {
            StockMovement::create([
                'movement_number' => sprintf('MOV-2612-%04d', $movSeq++),
                'movement_type' => $type,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'material_id' => $matId,
                'batch_id' => $batchId,
                'from_location_id' => $from,
                'to_location_id' => $to,
                'qty_base' => $qty,
                'qty_alt' => $alt,
                'notes' => $notes,
                'created_by' => $userId,
            ]);
        };

        $logInit('GR_PO', $rmEms->id, $batchEms->id, null, $whPusat->id, 250, null, 'GR', $grEms->id, 'Penerimaan awal PO-2612-0001 (250g Emas 24K)', $gudang->id);
        $logInit('GR_PO', $rmBrl->id, $batchBrl->id, null, $whPusat->id, 40, 12.80, 'INITIAL', null, 'Saldo awal berlian round cut (40 butir / 12.80 karat)', $gudang->id);
        $logInit('GR_PO', $rmPrk->id, $batchPrk->id, null, $whPusat->id, 800, null, 'INITIAL', null, 'Saldo awal perak granul 999 (800 g) untuk produksi PP', $gudang->id);
        $logInit('GR_PO', $rmZrc->id, $batchZrc->id, null, $whPusat->id, 200, 10.00, 'INITIAL', null, 'Saldo awal batu zirkon putih AAA (200 butir / 10.00 karat) untuk produksi PP', $gudang->id);
        $logInit('GR_PO', $fgCnc->id, $batchCnc->id, null, $whPusat->id, 7, null, 'SPK', null, 'Serah terima produksi SPK-2026-0101 (7 pcs)', $gudang->id);
        $logInit('TRANSFER', $fgCnc->id, $batchCnc->id, $whPusat->id, $tokoPusat->id, 3, null, 'INITIAL', null, 'Alokasi display awal Toko Pusat', $gudang->id);
        $logInit('GR_PO', $fgKlg->id, $batchKlg->id, null, $whPusat->id, 7, null, 'SPK', null, 'Serah terima produksi SPK-2026-0102 (7 pcs)', $gudang->id);
        $logInit('TRANSFER', $fgKlg->id, $batchKlg->id, $whPusat->id, $cbgBdg->id, 2, null, 'INITIAL', null, 'Alokasi stok awal Cabang Bandung', $gudang->id);
        $logInit('GR_PO', $fgGlg->id, $batchGlg->id, null, $whPusat->id, 5, null, 'SPK', null, 'Serah terima produksi SPK-2026-0103 (5 pcs)', $gudang->id);
        $logInit('TRANSFER', $fgGlg->id, $batchGlg->id, $whPusat->id, $evtExb->id, 1, null, 'INITIAL', null, 'Display pameran JCC Senayan', $gudang->id);
        $logInit('GR_PO', $fgAnt->id, $batchAnt->id, null, $tokoPusat->id, 17, null, 'SPK', null, 'Serah terima produksi SPK-2026-0104 (17 pcs)', $gudang->id);
        $logInit('TRANSFER', $fgAnt->id, $batchAnt->id, $tokoPusat->id, $cbgJkt->id, 5, null, 'INITIAL', null, 'Alokasi stok awal Cabang Jakarta Selatan', $gudang->id);

        // 10. PRE-SEEDED TRANSACTION #1: 1 PENDING_APPROVAL PR (ready for ME54N)
        $prPending = PurchaseRequisition::create([
            'pr_number' => 'PR-2612-0001',
            'source_type' => 'LOW_STOCK',
            'request_location_id' => $whPusat->id,
            'status' => 'PENDING_APPROVAL',
            'requested_by' => $gudang->id,
            'notes' => 'Replenishment stok minimum komponen rangka cincin 18K & perak granul 999.',
        ]);
        PrItem::create([
            'pr_id' => $prPending->id,
            'material_id' => $scRng->id,
            'qty_requested' => 15,
            'estimated_price' => 4250000,
            'required_date' => now()->addDays(6)->toDateString(),
            'notes' => 'Stok gudang 0 pcs (min stock 10 pcs)',
        ]);
        PrItem::create([
            'pr_id' => $prPending->id,
            'material_id' => $rmPrk->id,
            'qty_requested' => 600,
            'estimated_price' => 21000,
            'required_date' => now()->addDays(7)->toDateString(),
            'notes' => 'Persiapan koleksi anting perak akhir tahun',
        ]);
        DocumentFlowService::record('PR', $prPending->id, 'PR', $prPending->pr_number, $prPending->id, 'PENDING_APPROVAL', 'Menunggu persetujuan Manager (ME54N)');

        // 11. PRE-SEEDED TRANSACTION #2: 1 OPEN PO for 20 butir RM-BTU-BRL from CV Permata Agung Gemstones
        $poOpen = PurchaseOrder::create([
            'po_number' => 'PO-2612-0002',
            'supplier_id' => $supPermata->id,
            'destination_location_id' => $whPusat->id,
            'order_date' => now()->subDays(2)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'OPEN',
            'total_amount' => 20 * 1750000,
            'notes' => 'PO Batu Berlian Round Cut VVS1 — siap uji GR MIGO + auto serial/barcode + Dual UOM (butir & karat).',
            'created_by' => $purchasing->id,
        ]);
        PoItem::create([
            'po_id' => $poOpen->id,
            'material_id' => $rmBrl->id,
            'qty_ordered' => 20,
            'qty_received' => 0,
            'alt_qty_ordered' => 6.400,
            'alt_qty_received' => 0,
            'unit_price' => 1750000,
            'subtotal' => 20 * 1750000,
        ]);
        DocumentFlowService::record('PO', $poOpen->id, 'PO', $poOpen->po_number, $poOpen->id, 'OPEN', '20 butir (6.40 karat) Batu Berlian — CV Permata Agung Gemstones');

        // 12. PRE-SEEDED TRANSACTION #3: 1 OVERDUE PO (due date 3 days ago)
        $poOverdue = PurchaseOrder::create([
            'po_number' => 'PO-2612-0003',
            'supplier_id' => $supRangka->id,
            'destination_location_id' => $whPusat->id,
            'order_date' => now()->subDays(9)->toDateString(),
            'due_date' => now()->subDays(3)->toDateString(),
            'status' => 'OPEN',
            'total_amount' => 25 * 1450000,
            'notes' => 'Pengadaan pengait kalung 18K — TERLAMBAT 3 hari dari jadwal kirim supplier!',
            'created_by' => $purchasing->id,
        ]);
        PoItem::create([
            'po_id' => $poOverdue->id,
            'material_id' => $scKai->id,
            'qty_ordered' => 25,
            'qty_received' => 0,
            'unit_price' => 1450000,
            'subtotal' => 25 * 1450000,
        ]);
        DocumentFlowService::record('PO', $poOverdue->id, 'PO', $poOverdue->po_number, $poOverdue->id, 'OVERDUE', 'Jatuh tempo 3 hari lalu — follow up PT Karya Rangka Presisi');

        // 13. PRE-SEEDED TRANSACTION #4: 1 DELIVERED_IN_TRANSIT STO (WH-PUSAT -> CBG-BDG, 1 pc FG-CNC-750)
        $sto = StockTransportOrder::create([
            'sto_number' => 'STO-2612-0001',
            'from_location_id' => $whPusat->id,
            'to_location_id' => $cbgBdg->id,
            'order_date' => now()->subDay()->toDateString(),
            'expected_date' => now()->toDateString(),
            'status' => 'DELIVERED_IN_TRANSIT',
            'notes' => 'Pengiriman 1 pc Cincin Berlian Solitaire 18K ke Cabang Bandung (siap uji GR STO di MIGO).',
            'created_by' => $gudang->id,
        ]);
        $stoItem = StoItem::create([
            'sto_id' => $sto->id,
            'material_id' => $fgCnc->id,
            'batch_id' => $batchCnc->id,
            'qty_requested' => 1,
            'qty_shipped' => 1,
            'qty_received' => 0,
        ]);
        $doSto = OutboundDelivery::create([
            'delivery_number' => 'DO-2612-0001',
            'delivery_type' => 'STO',
            'reference_id' => $sto->id,
            'from_location_id' => $whPusat->id,
            'to_location_id' => $cbgBdg->id,
            'delivery_date' => now()->subDay()->toDateString(),
            'picking_status' => 'PICKED',
            'pgi_status' => 'POSTED',
            'pgi_at' => now()->subHours(18),
            'notes' => 'Kurir internal bersegel — PGI sudah diposting, stok dalam perjalanan (in-transit).',
            'created_by' => $gudang->id,
            'pgi_by' => $gudang->id,
        ]);
        DeliveryItem::create([
            'delivery_id' => $doSto->id,
            'sto_item_id' => $stoItem->id,
            'material_id' => $fgCnc->id,
            'batch_id' => $batchCnc->id,
            'qty_required' => 1,
            'qty_picked' => 1,
            'scanned_barcode' => $batchCnc->barcode,
        ]);
        $logInit('GI_STO', $fgCnc->id, $batchCnc->id, $whPusat->id, $cbgBdg->id, 1, null, 'DELIVERY', $doSto->id, 'PGI STO-2612-0001 (In-Transit ke CBG-BDG)', $gudang->id);

        DocumentFlowService::record('STO', $sto->id, 'STO', $sto->sto_number, $sto->id, 'DELIVERED_IN_TRANSIT', 'Transfer WH-PUSAT → CBG-BDG (1 pc FG-CNC-750)');
        DocumentFlowService::record('STO', $sto->id, 'DELIVERY', $doSto->delivery_number, $doSto->id, 'PICKED', 'Picking scan barcode '.$batchCnc->serial_number);
        DocumentFlowService::record('STO', $sto->id, 'PGI', $doSto->delivery_number, $doSto->id, 'POSTED', 'Mov 641 — Stok berkurang di WH-PUSAT & masuk In-Transit CBG-BDG');

        // 14. PRE-SEEDED TRANSACTION #5: Completed end-to-end Order-to-Cash (SO -> DO -> PGI -> Billing -> PAID)
        $pricing = new PricingService();
        $cncPrice = $pricing->calculateMaterialPrice($fgCnc, 4.5, $batchCnc);
        $antPrice = $pricing->calculateMaterialPrice($fgAnt, 5.0, $batchAnt);
        $soTotal = $cncPrice['unit_price'] + ($antPrice['unit_price'] * 2);

        $soPaid = SalesOrder::create([
            'so_number' => 'SO-2612-0001',
            'customer_id' => $custNadia->id,
            'sales_location_id' => $tokoPusat->id,
            'channel' => 'STORE',
            'order_date' => now()->toDateString(),
            'availability_status' => 'AVAILABLE',
            'status' => 'PAID',
            'total_amount' => $soTotal,
            'notes' => 'Pembelian VIP di Toko Pusat — selesai lunas (contoh lengkap Order-to-Cash).',
            'created_by' => $admin->id,
        ]);
        $soItem1 = SoItem::create([
            'so_id' => $soPaid->id,
            'material_id' => $fgCnc->id,
            'batch_id' => $batchCnc->id,
            'qty' => 1,
            'weight_gram' => 4.500,
            'purity' => 750,
            'metal_price_per_gram' => $cncPrice['daily_metal_price'],
            'making_charge' => $cncPrice['making_charge'],
            'stone_value' => $cncPrice['stone_value'],
            'unit_price' => $cncPrice['unit_price'],
            'subtotal' => $cncPrice['unit_price'],
            'available_qty_at_order' => 3,
            'shortage_qty' => 0,
        ]);
        $soItem2 = SoItem::create([
            'so_id' => $soPaid->id,
            'material_id' => $fgAnt->id,
            'batch_id' => $batchAnt->id,
            'qty' => 2,
            'weight_gram' => 5.000,
            'purity' => 925,
            'metal_price_per_gram' => $antPrice['daily_metal_price'],
            'making_charge' => $antPrice['making_charge'],
            'stone_value' => $antPrice['stone_value'],
            'unit_price' => $antPrice['unit_price'],
            'subtotal' => $antPrice['unit_price'] * 2,
            'available_qty_at_order' => 12,
            'shortage_qty' => 0,
        ]);

        $doSo = OutboundDelivery::create([
            'delivery_number' => 'DO-2612-0002',
            'delivery_type' => 'SO',
            'reference_id' => $soPaid->id,
            'from_location_id' => $tokoPusat->id,
            'delivery_date' => now()->toDateString(),
            'picking_status' => 'PICKED',
            'pgi_status' => 'POSTED',
            'pgi_at' => now()->subHours(3),
            'notes' => 'Diserahkan langsung di counter VIP Toko Pusat.',
            'created_by' => $admin->id,
            'pgi_by' => $admin->id,
        ]);
        DeliveryItem::create([
            'delivery_id' => $doSo->id,
            'so_item_id' => $soItem1->id,
            'material_id' => $fgCnc->id,
            'batch_id' => $batchCnc->id,
            'qty_required' => 1,
            'qty_picked' => 1,
            'scanned_barcode' => $batchCnc->barcode,
        ]);
        DeliveryItem::create([
            'delivery_id' => $doSo->id,
            'so_item_id' => $soItem2->id,
            'material_id' => $fgAnt->id,
            'batch_id' => $batchAnt->id,
            'qty_required' => 2,
            'qty_picked' => 2,
            'scanned_barcode' => $batchAnt->barcode,
        ]);
        $logInit('GI_SO', $fgCnc->id, $batchCnc->id, $tokoPusat->id, null, 1, null, 'DELIVERY', $doSo->id, 'PGI SO-2612-0001 (Ibu Nadia Kusuma)', $admin->id);
        $logInit('GI_SO', $fgAnt->id, $batchAnt->id, $tokoPusat->id, null, 2, null, 'DELIVERY', $doSo->id, 'PGI SO-2612-0001 (Ibu Nadia Kusuma)', $admin->id);

        $invPaid = BillingInvoice::create([
            'invoice_number' => 'INV-2612-0001',
            'so_id' => $soPaid->id,
            'delivery_id' => $doSo->id,
            'customer_id' => $custNadia->id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'total_amount' => $soTotal,
            'paid_amount' => $soTotal,
            'ar_status' => 'PAID',
            'fi_ar_posted' => true,
            'paid_at' => now()->subHours(2),
            'payment_method' => 'Transfer BCA Priority',
            'payment_notes' => 'Pelunasan penuh sesuai invoice.',
            'created_by' => $admin->id,
        ]);

        DocumentFlowService::record('SO', $soPaid->id, 'SO', $soPaid->so_number, $soPaid->id, 'PAID', 'Order dibuat di TOKO-PST — ATP check AVAILABLE');
        DocumentFlowService::record('SO', $soPaid->id, 'DELIVERY', $doSo->delivery_number, $doSo->id, 'PICKED', 'Picking barcode SPK-2026-0101 & SPK-2026-0104 selesai');
        DocumentFlowService::record('SO', $soPaid->id, 'PGI', $doSo->delivery_number, $doSo->id, 'POSTED', 'Mov 601 — Stok otomatis terpotong di TOKO-PST');
        DocumentFlowService::record('SO', $soPaid->id, 'BILLING', $invPaid->invoice_number, $invPaid->id, 'POSTED_AR', 'FI-AR Posted otomatis — Total Rp '.number_format($soTotal, 0, ',', '.'));
        DocumentFlowService::record('SO', $soPaid->id, 'PAYMENT', $invPaid->invoice_number, $invPaid->id, 'PAID', 'Lunas via Transfer BCA Priority');

        // 15. PRE-SEEDED TRANSACTION #6: 1 OPEN SO for PP-FI live MRP interoperability (Butik Aura Jewels, 10 pcs FG-CNC-750)
        $soOpenPp = SalesOrder::create([
            'so_number' => 'SO-2612-0002',
            'customer_id' => $custAura->id,
            'sales_location_id' => $tokoPusat->id,
            'channel' => 'BRANCH',
            'order_date' => now()->toDateString(),
            'availability_status' => 'SHORTAGE_PR_TRIGGERED',
            'status' => 'OPEN',
            'total_amount' => $cncPrice['unit_price'] * 10,
            'notes' => 'Pesanan butik 10 pcs Cincin Berlian Solitaire 18K — siap diproses MRP & SPK pada modul PP.',
            'created_by' => $salesBdg->id,
        ]);
        SoItem::create([
            'so_id' => $soOpenPp->id,
            'material_id' => $fgCnc->id,
            'batch_id' => null,
            'qty' => 10,
            'weight_gram' => 4.500,
            'purity' => 750,
            'metal_price_per_gram' => $cncPrice['daily_metal_price'],
            'making_charge' => $cncPrice['making_charge'],
            'stone_value' => $cncPrice['stone_value'],
            'unit_price' => $cncPrice['unit_price'],
            'subtotal' => $cncPrice['unit_price'] * 10,
            'available_qty_at_order' => 2,
            'shortage_qty' => 8,
        ]);
        DocumentFlowService::record('SO', $soOpenPp->id, 'SO', $soOpenPp->so_number, $soOpenPp->id, 'OPEN', 'Pesanan 10 pcs FG-CNC-750 — menunggu perencanaan produksi (PP MRP)');
    }
}

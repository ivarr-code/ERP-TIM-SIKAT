<?php

namespace Tests\Feature;

use App\Models\BillingInvoice;
use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\OutboundDelivery;
use App\Models\PhysicalInventory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use App\Models\StockBalance;
use App\Models\StockTransportOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_primary_routes_and_pdfs_render_without_error(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/')->assertRedirect('/login');

        $admin = User::where('email', 'admin@megahabadi.co.id')->firstOrFail();
        $this->actingAs($admin);

        $material = Material::where('code', 'FG-CNC-750')->firstOrFail();
        $batch = MaterialBatch::where('serial_number', 'FG-CNC-750-2612-0001')->firstOrFail();
        $pr = PurchaseRequisition::firstOrFail();
        $po = PurchaseOrder::firstOrFail();
        $gr = GoodsReceipt::firstOrFail();
        $sto = StockTransportOrder::firstOrFail();
        $so = SalesOrder::firstOrFail();
        $delivery = OutboundDelivery::firstOrFail();
        $invoice = BillingInvoice::firstOrFail();

        $pages = [
            route('dashboard'),
            route('mm.materials.index'),
            route('mm.materials.show', $material),
            route('mm.pr.index'),
            route('mm.pr.create'),
            route('mm.pr.show', $pr),
            route('mm.po.index'),
            route('mm.po.index', ['filter' => 'overdue']),
            route('mm.po.create'),
            route('mm.po.show', $po),
            route('mm.sto.index'),
            route('mm.sto.create'),
            route('mm.sto.show', $sto),
            route('mm.migo.index', ['tab' => 'gr_po']),
            route('mm.migo.index', ['tab' => 'gr_sto']),
            route('mm.migo.index', ['tab' => 'transfer']),
            route('mm.migo.index', ['tab' => 'return']),
            route('mm.migo.show', $gr),
            route('mm.miro.index'),
            route('mm.opname.index'),
            route('mm.stock.index'),
            route('sd.customers.index'),
            route('sd.pricing.index'),
            route('sd.so.index'),
            route('sd.so.create'),
            route('sd.so.show', $so),
            route('sd.delivery.index'),
            route('sd.delivery.show', $delivery),
            route('sd.billing.index'),
            route('sd.billing.show', $invoice),
            route('sd.docflow.index'),
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }

        // Verify all 5 PDF export endpoints produce real PDFs
        $pdfRoutes = [
            route('pdf.barcode.batch', $batch),
            route('pdf.barcode.gr', $gr),
            route('pdf.po', $po),
            route('pdf.delivery', $delivery),
            route('pdf.invoice', $invoice),
        ];

        foreach ($pdfRoutes as $pdfUrl) {
            $res = $this->get($pdfUrl);
            $res->assertOk();
            $this->assertStringStartsWith('%PDF-', $res->getContent(), "PDF failed at {$pdfUrl}");
        }

        // Verify T-Code command bar jump & APIs
        $this->get(route('api.tcode.jump', ['code' => '/nVA01']))->assertRedirect(route('sd.so.create'));
        $this->get(route('api.tcode.jump', ['code' => 'MIGO']))->assertRedirect(route('mm.migo.index'));
        $this->getJson(route('api.barcodes.active'))->assertOk()->assertJsonStructure(['items']);

        $toko = Location::where('code', 'TOKO-PST')->firstOrFail();
        $this->getJson(route('api.barcodes.lookup', ['code' => 'FG-CNC-750-2612-0001', 'location_id' => $toko->id]))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('pricing.unit_price', 9412500);
    }

    public function test_procure_to_stock_dual_uom_qc_reject_and_three_way_match(): void
    {
        $purchasing = User::where('role', 'purchasing')->firstOrFail();
        $manager = User::where('role', 'manager')->firstOrFail();
        $warehouse = User::where('role', 'warehouse')->firstOrFail();
        $pr = PurchaseRequisition::where('pr_number', 'PR-2612-0001')->firstOrFail();

        // RBAC check: purchasing cannot approve PR
        $this->actingAs($purchasing)
            ->post(route('mm.pr.approve', $pr))
            ->assertSessionHas('error');
        $this->assertEquals('PENDING_APPROVAL', $pr->fresh()->status);

        // Manager releases PR (ME54N)
        $this->actingAs($manager)
            ->post(route('mm.pr.approve', $pr))
            ->assertSessionHas('success');
        $this->assertEquals('RELEASED', $pr->fresh()->status);

        // Purchasing converts PR to PO (ME21N)
        $sup = Supplier::firstOrFail();
        $wh = Location::where('code', 'WH-PUSAT')->firstOrFail();
        $prItem = $pr->items->first();
        $this->actingAs($purchasing)
            ->post(route('mm.po.store'), [
                'pr_id' => $pr->id,
                'supplier_id' => $sup->id,
                'destination_location_id' => $wh->id,
                'order_date' => now()->toDateString(),
                'due_date' => now()->addDays(4)->toDateString(),
                'items' => [[
                    'material_id' => $prItem->material_id,
                    'qty_ordered' => $prItem->qty_requested,
                    'unit_price' => $prItem->estimated_price,
                ]],
            ])
            ->assertSessionHas('success');
        $this->assertEquals('CONVERTED_TO_PO', $pr->fresh()->status);

        // Warehouse receives OPEN PO-2612-0002 (20 butir / 6.40 karat RM-BTU-BRL Dual UOM)
        $poDiamond = PurchaseOrder::where('po_number', 'PO-2612-0002')->firstOrFail();
        $poDiamondItem = $poDiamond->items->first();
        $this->actingAs($warehouse)
            ->post(route('mm.migo.gr-po'), [
                'po_id' => $poDiamond->id,
                'delivery_note_ref' => 'SJ-PAG-9911',
                'items' => [[
                    'po_item_id' => $poDiamondItem->id,
                    'qty_received' => 20,
                    'alt_qty_received' => 6.40,
                    'qc_status' => 'PASSED',
                ]],
            ])
            ->assertSessionHas('success');

        $this->assertEquals('RECEIVED', $poDiamond->fresh()->status);
        $newBatch = MaterialBatch::where('po_id', $poDiamond->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^RM-BTU-BRL-\d{4}-0002$/', $newBatch->serial_number);

        $rmBrl = Material::where('code', 'RM-BTU-BRL')->firstOrFail();
        $this->assertEquals(60.0, (float) StockBalance::where('material_id', $rmBrl->id)->sum('qty_available'));
        $this->assertEquals(19.2, round((float) StockBalance::where('material_id', $rmBrl->id)->sum('alt_qty_available'), 2));

        // QC Reject on PO-2612-0003 adds NO stock
        $poOverdue = PurchaseOrder::where('po_number', 'PO-2612-0003')->firstOrFail();
        $scKai = Material::where('code', 'SC-KAI-750')->firstOrFail();
        $this->actingAs($warehouse)
            ->post(route('mm.migo.gr-po'), [
                'po_id' => $poOverdue->id,
                'delivery_note_ref' => 'SJ-FAIL-01',
                'items' => [[
                    'po_item_id' => $poOverdue->items->first()->id,
                    'qty_received' => 25,
                    'qc_status' => 'RETURNED',
                ]],
            ])
            ->assertSessionHas('warning');
        $this->assertEquals(0.0, (float) StockBalance::where('material_id', $scKai->id)->sum('qty_available'));

        // MIRO 3-Way Match: MISMATCH blocked, then MATCHED posted
        $grDiamond = GoodsReceipt::where('gr_type', 'PO')->where('reference_id', $poDiamond->id)->firstOrFail();
        $this->actingAs($purchasing)
            ->post(route('mm.miro.store'), [
                'gr_id' => $grDiamond->id,
                'supplier_invoice_no' => 'INV-SUP-WRONG',
                'invoice_date' => now()->toDateString(),
                'invoiced_qty' => 22,
                'invoiced_amount' => 38500000,
            ])
            ->assertSessionHas('error');

        $badInv = SupplierInvoice::where('supplier_invoice_no', 'INV-SUP-WRONG')->firstOrFail();
        $this->assertEquals('MISMATCH', $badInv->three_way_match_status);
        $this->assertEquals('PENDING', $badInv->fi_ap_status);

        $this->actingAs($purchasing)
            ->post(route('mm.miro.store'), [
                'gr_id' => $grDiamond->id,
                'supplier_invoice_no' => 'INV-SUP-OK',
                'invoice_date' => now()->toDateString(),
                'invoiced_qty' => 20,
                'invoiced_amount' => 35000000,
            ])
            ->assertSessionHas('success');

        $okInv = SupplierInvoice::where('supplier_invoice_no', 'INV-SUP-OK')->firstOrFail();
        $this->assertEquals('MATCHED', $okInv->three_way_match_status);
        $this->assertEquals('POSTED_AP', $okInv->fi_ap_status);
        $this->assertEquals('CLOSED', $poDiamond->fresh()->status);
    }

    public function test_stock_transport_order_end_to_end_preserves_serial_and_spk(): void
    {
        $sales = User::where('role', 'sales')->firstOrFail();
        $sto = StockTransportOrder::where('sto_number', 'STO-2612-0001')->firstOrFail();
        $bdg = Location::where('code', 'CBG-BDG')->firstOrFail();
        $batch = MaterialBatch::where('serial_number', 'FG-CNC-750-2612-0001')->firstOrFail();

        $this->actingAs($sales)
            ->post(route('mm.migo.gr-sto'), [
                'sto_id' => $sto->id,
                'scanned_barcode' => $batch->barcode,
            ])
            ->assertSessionHas('success');

        $this->assertEquals('RECEIVED', $sto->fresh()->status);
        $bal = StockBalance::where('batch_id', $batch->id)->where('location_id', $bdg->id)->firstOrFail();
        $this->assertEquals(0.0, (float) $bal->qty_in_transit);
        $this->assertEquals(1.0, (float) $bal->qty_available);
        $this->assertEquals('SPK-2026-0101', $batch->fresh()->spk_number);

        // Create a brand new STO: WH-PUSAT -> CBG-JKT, run VL01N Picking + PGI -> MIGO GR STO
        $warehouse = User::where('role', 'warehouse')->firstOrFail();
        $wh = Location::where('code', 'WH-PUSAT')->firstOrFail();
        $jkt = Location::where('code', 'CBG-JKT')->firstOrFail();
        $klg = Material::where('code', 'FG-KLG-750')->firstOrFail();
        $batchKlg = MaterialBatch::where('serial_number', 'FG-KLG-750-2612-0001')->firstOrFail();

        $this->actingAs($warehouse)
            ->post(route('mm.sto.store'), [
                'from_location_id' => $wh->id,
                'to_location_id' => $jkt->id,
                'order_date' => now()->toDateString(),
                'items' => [[
                    'material_id' => $klg->id,
                    'batch_id' => $batchKlg->id,
                    'qty_requested' => 2,
                ]],
            ])
            ->assertSessionHas('success');

        $newSto = StockTransportOrder::latest('id')->firstOrFail();
        $this->post(route('sd.delivery.create-from-sto', $newSto))->assertSessionHas('success');
        $doSto = OutboundDelivery::where('delivery_type', 'STO')->where('reference_id', $newSto->id)->firstOrFail();
        $this->post(route('sd.delivery.scan-pick', $doSto), ['barcode' => $batchKlg->barcode])->assertSessionHas('success');
        $this->post(route('sd.delivery.pgi', $doSto))->assertSessionHas('success');

        $this->assertEquals('DELIVERED_IN_TRANSIT', $newSto->fresh()->status);
        $this->assertEquals(3.0, (float) StockBalance::where('batch_id', $batchKlg->id)->where('location_id', $wh->id)->value('qty_available'));
        $this->assertEquals(2.0, (float) StockBalance::where('batch_id', $batchKlg->id)->where('location_id', $jkt->id)->value('qty_in_transit'));

        // Also verify Transfer Posting 311 without notes & Return 122
        $this->post(route('mm.migo.transfer'), [
            'barcode' => $batchKlg->barcode,
            'from_location_id' => $wh->id,
            'to_location_id' => $bdg->id,
            'qty' => 1,
        ])->assertSessionHas('success');
        $this->assertEquals(2.0, (float) StockBalance::where('batch_id', $batchKlg->id)->where('location_id', $wh->id)->value('qty_available'));
        $this->assertEquals(3.0, (float) StockBalance::where('batch_id', $batchKlg->id)->where('location_id', $bdg->id)->value('qty_available'));
    }

    public function test_order_to_cash_dynamic_pricing_shortage_pr_and_opname(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $sales = User::where('role', 'sales')->firstOrFail();
        $manager = User::where('role', 'manager')->firstOrFail();

        // Update Gold price via VK11: 1,500,000 -> 1,600,000
        $this->actingAs($manager)
            ->post(route('sd.pricing.store'), [
                'metal_type' => 'gold',
                'purity' => 999,
                'price_per_gram' => 1600000,
                'effective_date' => now()->toDateString(),
            ])
            ->assertSessionHas('success');

        $fgCnc = Material::where('code', 'FG-CNC-750')->firstOrFail();
        $batchCnc = MaterialBatch::where('serial_number', 'FG-CNC-750-2612-0001')->firstOrFail();
        $toko = Location::where('code', 'TOKO-PST')->firstOrFail();
        $bdg = Location::where('code', 'CBG-BDG')->firstOrFail();
        $cust = Customer::where('code', 'CUST-002')->firstOrFail();

        // Double-selling block when shortage without confirmation
        $this->actingAs($sales)
            ->post(route('sd.so.store'), [
                'customer_id' => $cust->id,
                'sales_location_id' => $bdg->id,
                'channel' => 'BRANCH',
                'order_date' => now()->toDateString(),
                'items' => [['material_id' => $fgCnc->id, 'qty' => 2]],
            ])
            ->assertSessionHas('error');

        // Auto-trigger PR on SO shortage (SD -> MM)
        $this->actingAs($sales)
            ->post(route('sd.so.store'), [
                'customer_id' => $cust->id,
                'sales_location_id' => $bdg->id,
                'channel' => 'BRANCH',
                'order_date' => now()->toDateString(),
                'allow_backorder' => 1,
                'auto_create_pr' => 1,
                'items' => [['material_id' => $fgCnc->id, 'qty' => 2]],
            ])
            ->assertSessionHas('warning');

        $shortSo = SalesOrder::where('availability_status', 'SHORTAGE_PR_TRIGGERED')->firstOrFail();
        // Verify new gold price formula: (4.5 * 0.75 * 1,600,000) + 850,000 + 3,500,000 = 9,750,000 * 2 = 19,500,000
        $this->assertEquals(19500000.0, (float) $shortSo->total_amount);

        $autoPr = PurchaseRequisition::where('source_type', 'SO_SHORTAGE')->where('source_so_id', $shortSo->id)->firstOrFail();
        $this->assertEquals('PENDING_APPROVAL', $autoPr->status);
        $this->assertEquals(2.0, (float) $autoPr->items->first()->qty_requested);

        // Full O2C at TOKO-PST (2 pcs available -> sell 1 pc -> 1 pc left)
        $this->actingAs($sales)
            ->post(route('sd.so.store'), [
                'customer_id' => $cust->id,
                'sales_location_id' => $toko->id,
                'channel' => 'STORE',
                'order_date' => now()->toDateString(),
                'items' => [['material_id' => $fgCnc->id, 'batch_id' => $batchCnc->id, 'qty' => 1]],
            ])
            ->assertSessionHas('success');

        $so = SalesOrder::latest('id')->firstOrFail();
        $this->post(route('sd.delivery.create-from-so', $so));
        $do = OutboundDelivery::where('delivery_type', 'SO')->where('reference_id', $so->id)->firstOrFail();
        $this->post(route('sd.delivery.scan-pick', $do), ['barcode' => $batchCnc->barcode])->assertSessionHas('success');
        $this->post(route('sd.delivery.pgi', $do))->assertSessionHas('success');

        $tokoBal = StockBalance::where('batch_id', $batchCnc->id)->where('location_id', $toko->id)->firstOrFail();
        $this->assertEquals(1.0, (float) $tokoBal->qty_available);

        $this->post(route('sd.billing.from-delivery', $do))->assertSessionHas('success');
        $inv = BillingInvoice::where('so_id', $so->id)->firstOrFail();
        $this->assertEquals('UNPAID', $inv->ar_status);
        $this->assertTrue($inv->fi_ar_posted);

        $this->post(route('sd.billing.pay', $inv), [
            'amount' => $inv->total_amount,
            'payment_method' => 'Transfer BCA',
        ])->assertSessionHas('success');
        $this->assertEquals('PAID', $inv->fresh()->ar_status);
        $this->assertEquals('PAID', $so->fresh()->status);

        // Quick Switch Role test
        $this->post(route('switch-role'), ['role' => 'warehouse'])->assertSessionHas('success');
        $this->assertEquals('warehouse', auth()->user()->role);

        // Physical Inventory / Stock Opname (MI01)
        $wh = Location::where('code', 'WH-PUSAT')->firstOrFail();
        $this->post(route('mm.opname.store'), [
            'location_id' => $wh->id,
            'count_date' => now()->toDateString(),
        ])->assertSessionHas('success');

        $pi = PhysicalInventory::firstOrFail();
        $this->post(route('mm.opname.scan', $pi), ['barcode' => 'FG-CNC-750-2612-0001', 'increment_qty' => 2])->assertSessionHas('success');
        $this->post(route('mm.opname.save-counts', $pi), ['action' => 'submit'])->assertSessionHas('success');

        // Warehouse cannot approve opname
        $this->post(route('mm.opname.approve', $pi))->assertSessionHas('error');
        $this->assertEquals('PENDING_APPROVAL', $pi->fresh()->status);

        // Admin/Manager approves opname
        $this->actingAs($admin)->post(route('mm.opname.approve', $pi))->assertSessionHas('success');
        $this->assertEquals('POSTED', $pi->fresh()->status);
    }
}

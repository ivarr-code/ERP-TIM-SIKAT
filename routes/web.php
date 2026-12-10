<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MM\GoodsMovementController;
use App\Http\Controllers\MM\InvoiceVerificationController;
use App\Http\Controllers\MM\MaterialController;
use App\Http\Controllers\MM\PhysicalInventoryController;
use App\Http\Controllers\MM\PurchaseOrderController;
use App\Http\Controllers\MM\PurchaseRequisitionController;
use App\Http\Controllers\MM\StockOverviewController;
use App\Http\Controllers\MM\StockTransportOrderController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\SD\BillingInvoiceController;
use App\Http\Controllers\SD\CustomerController;
use App\Http\Controllers\SD\DocumentFlowController;
use App\Http\Controllers\SD\MetalPriceController;
use App\Http\Controllers\SD\OutboundDeliveryController;
use App\Http\Controllers\SD\SalesOrderController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/login/demo/{user}', [AuthController::class, 'demoLogin'])->name('login.demo');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/switch-role', [AuthController::class, 'switchRole'])->name('switch-role');

    // SAP Fiori Launchpad Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Internal API for T-Code Jump, Barcode Simulator, Barcode Lookup & ATP Check
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/tcode/jump', [ApiController::class, 'jumpTCode'])->name('tcode.jump');
        Route::get('/barcodes/active', [ApiController::class, 'activeBarcodes'])->name('barcodes.active');
        Route::get('/barcodes/lookup', [ApiController::class, 'lookupBarcode'])->name('barcodes.lookup');
        Route::get('/availability-check', [ApiController::class, 'availabilityCheck'])->name('availability-check');
    });

    // =========================================================================
    // MATERIALS MANAGEMENT (MM)
    // =========================================================================
    Route::prefix('mm')->name('mm.')->group(function () {
        // MM01 / MM03 Material Master & Suppliers
        Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
        Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store')
            ->middleware('role:admin,purchasing,manager,warehouse');
        Route::get('/materials/{material}', [MaterialController::class, 'show'])->name('materials.show');
        Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update')
            ->middleware('role:admin,purchasing,manager,warehouse');
        Route::post('/suppliers', [MaterialController::class, 'storeSupplier'])->name('suppliers.store')
            ->middleware('role:admin,purchasing,manager');

        // ME51N / ME54N Purchase Requisitions & Approval
        Route::get('/purchase-requisitions', [PurchaseRequisitionController::class, 'index'])->name('pr.index');
        Route::get('/purchase-requisitions/create', [PurchaseRequisitionController::class, 'create'])->name('pr.create');
        Route::post('/purchase-requisitions', [PurchaseRequisitionController::class, 'store'])->name('pr.store');
        Route::get('/purchase-requisitions/{pr}', [PurchaseRequisitionController::class, 'show'])->name('pr.show');
        Route::post('/purchase-requisitions/{pr}/submit', [PurchaseRequisitionController::class, 'submit'])->name('pr.submit');
        Route::post('/purchase-requisitions/{pr}/approve', [PurchaseRequisitionController::class, 'approve'])->name('pr.approve')
            ->middleware('role:admin,manager');
        Route::post('/purchase-requisitions/{pr}/reject', [PurchaseRequisitionController::class, 'reject'])->name('pr.reject')
            ->middleware('role:admin,manager');

        // ME21N / ME2N Purchase Orders & Monitoring
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('po.index');
        Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('po.create')
            ->middleware('role:admin,purchasing,manager');
        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('po.store')
            ->middleware('role:admin,purchasing,manager');
        Route::get('/purchase-orders/{po}', [PurchaseOrderController::class, 'show'])->name('po.show');
        Route::post('/purchase-orders/{po}/cancel', [PurchaseOrderController::class, 'cancel'])->name('po.cancel')
            ->middleware('role:admin,purchasing,manager');

        // ME27 Stock Transport Orders (STO)
        Route::get('/sto', [StockTransportOrderController::class, 'index'])->name('sto.index');
        Route::get('/sto/create', [StockTransportOrderController::class, 'create'])->name('sto.create')
            ->middleware('role:admin,purchasing,manager,warehouse,sales');
        Route::post('/sto', [StockTransportOrderController::class, 'store'])->name('sto.store')
            ->middleware('role:admin,purchasing,manager,warehouse,sales');
        Route::get('/sto/{sto}', [StockTransportOrderController::class, 'show'])->name('sto.show');

        // MIGO Goods Movement (GR PO, GR STO, Transfer, Return)
        Route::get('/migo', [GoodsMovementController::class, 'index'])->name('migo.index');
        Route::post('/migo/gr-po', [GoodsMovementController::class, 'storeGrPo'])->name('migo.gr-po')
            ->middleware('role:admin,warehouse,manager');
        Route::post('/migo/gr-sto', [GoodsMovementController::class, 'storeGrSto'])->name('migo.gr-sto')
            ->middleware('role:admin,warehouse,sales,manager');
        Route::post('/migo/transfer', [GoodsMovementController::class, 'storeTransfer'])->name('migo.transfer')
            ->middleware('role:admin,warehouse,manager');
        Route::post('/migo/return', [GoodsMovementController::class, 'storeReturn'])->name('migo.return')
            ->middleware('role:admin,warehouse,manager,purchasing');
        Route::get('/migo/{gr}', [GoodsMovementController::class, 'show'])->name('migo.show');

        // MIRO Logistics Invoice Verification (3-Way Match)
        Route::get('/miro', [InvoiceVerificationController::class, 'index'])->name('miro.index');
        Route::post('/miro', [InvoiceVerificationController::class, 'store'])->name('miro.store')
            ->middleware('role:admin,purchasing,manager');
        Route::post('/miro/{invoice}/paid', [InvoiceVerificationController::class, 'markPaid'])->name('miro.mark-paid')
            ->middleware('role:admin,manager,purchasing');

        // MI01 Physical Inventory (Stock Opname)
        Route::get('/stock-opname', [PhysicalInventoryController::class, 'index'])->name('opname.index');
        Route::post('/stock-opname', [PhysicalInventoryController::class, 'store'])->name('opname.store')
            ->middleware('role:admin,warehouse,manager,sales');
        Route::get('/stock-opname/{opname}', [PhysicalInventoryController::class, 'show'])->name('opname.show');
        Route::post('/stock-opname/{opname}/scan', [PhysicalInventoryController::class, 'scan'])->name('opname.scan')
            ->middleware('role:admin,warehouse,manager,sales');
        Route::post('/stock-opname/{opname}/save', [PhysicalInventoryController::class, 'saveCounts'])->name('opname.save-counts')
            ->middleware('role:admin,warehouse,manager,sales');
        Route::post('/stock-opname/{opname}/approve', [PhysicalInventoryController::class, 'approve'])->name('opname.approve')
            ->middleware('role:admin,manager');

        // MMBE Realtime Stock Overview
        Route::get('/stock-overview', [StockOverviewController::class, 'index'])->name('stock.index');
    });

    // =========================================================================
    // SALES & DISTRIBUTION (SD)
    // =========================================================================
    Route::prefix('sd')->name('sd.')->group(function () {
        // XD01 Customer Master
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store')
            ->middleware('role:admin,sales,manager');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update')
            ->middleware('role:admin,sales,manager');

        // VK11 Pricing Condition (Daily Gold & Silver Metal Prices)
        Route::get('/pricing', [MetalPriceController::class, 'index'])->name('pricing.index');
        Route::post('/pricing', [MetalPriceController::class, 'store'])->name('pricing.store')
            ->middleware('role:admin,manager');

        // VA01 / VA03 Sales Orders & POS Barcode
        Route::get('/sales-orders', [SalesOrderController::class, 'index'])->name('so.index');
        Route::get('/sales-orders/create', [SalesOrderController::class, 'create'])->name('so.create')
            ->middleware('role:admin,sales,manager');
        Route::post('/sales-orders', [SalesOrderController::class, 'store'])->name('so.store')
            ->middleware('role:admin,sales,manager');
        Route::get('/sales-orders/{so}', [SalesOrderController::class, 'show'])->name('so.show');
        Route::post('/sales-orders/{so}/trigger-pr', [SalesOrderController::class, 'triggerPr'])->name('so.trigger-pr')
            ->middleware('role:admin,sales,manager');

        // VL01N Outbound Delivery, Picking Scan & Post Goods Issue (PGI)
        Route::get('/deliveries', [OutboundDeliveryController::class, 'index'])->name('delivery.index');
        Route::post('/deliveries/from-so/{so}', [OutboundDeliveryController::class, 'createFromSo'])->name('delivery.create-from-so')
            ->middleware('role:admin,sales,warehouse,manager');
        Route::post('/deliveries/from-sto/{sto}', [OutboundDeliveryController::class, 'createFromSto'])->name('delivery.create-from-sto')
            ->middleware('role:admin,warehouse,manager');
        Route::get('/deliveries/{delivery}', [OutboundDeliveryController::class, 'show'])->name('delivery.show');
        Route::post('/deliveries/{delivery}/scan-pick', [OutboundDeliveryController::class, 'scanPick'])->name('delivery.scan-pick')
            ->middleware('role:admin,sales,warehouse,manager');
        Route::post('/deliveries/{delivery}/reset-pick', [OutboundDeliveryController::class, 'resetPicking'])->name('delivery.reset-pick')
            ->middleware('role:admin,sales,warehouse,manager');
        Route::post('/deliveries/{delivery}/pgi', [OutboundDeliveryController::class, 'postGoodsIssue'])->name('delivery.pgi')
            ->middleware('role:admin,sales,warehouse,manager');

        // VF01 Billing Invoices & Realtime AR
        Route::get('/billing', [BillingInvoiceController::class, 'index'])->name('billing.index');
        Route::post('/billing/from-delivery/{delivery}', [BillingInvoiceController::class, 'storeFromDelivery'])->name('billing.from-delivery')
            ->middleware('role:admin,sales,manager');
        Route::get('/billing/{invoice}', [BillingInvoiceController::class, 'show'])->name('billing.show');
        Route::post('/billing/{invoice}/pay', [BillingInvoiceController::class, 'recordPayment'])->name('billing.pay')
            ->middleware('role:admin,sales,manager');

        // Unified Document Flow Tracker
        Route::get('/document-flow', [DocumentFlowController::class, 'index'])->name('docflow.index');
    });

    // =========================================================================
    // PRINTABLE PDF EXPORTS (DomPDF + Code 128 Barcode)
    // =========================================================================
    Route::prefix('pdf')->name('pdf.')->group(function () {
        Route::get('/barcode/batch/{batch}', [PdfController::class, 'barcodeBatch'])->name('barcode.batch');
        Route::get('/barcode/gr/{gr}', [PdfController::class, 'barcodeGr'])->name('barcode.gr');
        Route::get('/purchase-order/{po}', [PdfController::class, 'purchaseOrder'])->name('po');
        Route::get('/outbound-delivery/{delivery}', [PdfController::class, 'outboundDelivery'])->name('delivery');
        Route::get('/billing-invoice/{invoice}', [PdfController::class, 'billingInvoice'])->name('invoice');
    });
});

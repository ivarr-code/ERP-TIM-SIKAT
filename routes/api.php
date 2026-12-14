<?php

use App\Http\Controllers\Api\IntegrationApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('integration')
    ->middleware('integration.api')
    ->group(function () {
        // Explicit OPTIONS catch-all so CORS preflight always returns 204 cleanly
        Route::options('/{any?}', fn () => response('', 204))->where('any', '.*');

        Route::get('/health', [IntegrationApiController::class, 'health']);
        Route::get('/snapshot', [IntegrationApiController::class, 'snapshot']);

        // IF-02: PP -> SD (update SO promise date & production progress)
        Route::post('/sales-orders/{soNumber}/pp-status', [IntegrationApiController::class, 'updateSoPpStatus']);

        // IF-04: PP -> MM (create PR from MRP material shortage)
        Route::post('/purchase-requisitions', [IntegrationApiController::class, 'createPurchaseRequisition']);

        // IF-05a: PP -> MM (Goods Issue raw materials for SPK)
        Route::post('/goods-issue', [IntegrationApiController::class, 'postGoodsIssue']);

        // IF-05b: PP -> MM (Goods Receipt Finished Goods from SPK)
        Route::post('/goods-receipt-fg', [IntegrationApiController::class, 'postGoodsReceiptFg']);

        // IF-08: FI -> SD (mark Billing Invoice AR as PAID)
        Route::post('/billing-invoices/{invoiceNumber}/mark-paid', [IntegrationApiController::class, 'markBillingInvoicePaid']);

        // IF-06: FI -> MM (sync FI AP 3-way match / payment status)
        Route::post('/supplier-invoices/{invoiceId}/fi-sync', [IntegrationApiController::class, 'syncSupplierInvoiceFi']);
    });

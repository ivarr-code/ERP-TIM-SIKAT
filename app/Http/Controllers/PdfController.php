<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\GoodsReceipt;
use App\Models\MaterialBatch;
use App\Models\OutboundDelivery;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockTransportOrder;
use App\Services\BarcodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfController extends Controller
{
    private function renderPdf(string $view, array $data): \Barryvdh\DomPDF\PDF
    {
        $isVercel = env('VERCEL') || getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']);

        $options = [
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
        ];

        if ($isVercel) {
            foreach (['/tmp/dompdf/temp', '/tmp/dompdf/fonts'] as $dir) {
                if (! is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
            }
            $options['tempDir'] = '/tmp/dompdf/temp';
            $options['fontDir'] = '/tmp/dompdf/fonts';
            $options['fontCache'] = '/tmp/dompdf/fonts';
        }

        return Pdf::setOption($options)
            ->loadView($view, $data)
            ->setPaper('a4', 'portrait');
    }

    public function barcodeBatch(MaterialBatch $batch): Response
    {
        $batch->load('material', 'supplier');
        $labels = [[
            'batch' => $batch,
            'material' => $batch->material,
            'barcode_html' => BarcodeService::html($batch->barcode, 1, 38),
            'barcode_mini_html' => BarcodeService::html($batch->barcode, 1, 22),
            'qty_label' => null,
            'alt_label' => $batch->actual_carat ? number_format($batch->actual_carat, 2, ',', '.').' ct' : null,
        ]];

        $pdf = $this->renderPdf('pdf.barcode-label', [
            'title' => 'Label Barcode '.$batch->serial_number,
            'labels' => $labels,
        ]);

        return $pdf->stream("LABEL-{$batch->serial_number}.pdf");
    }

    public function barcodeGr(GoodsReceipt $gr): Response
    {
        $gr->load(['items.material', 'items.batch', 'location']);

        $labels = [];
        foreach ($gr->items as $item) {
            if (! $item->batch || $item->qc_status !== 'PASSED') {
                continue;
            }
            $labels[] = [
                'batch' => $item->batch,
                'material' => $item->material,
                'barcode_html' => BarcodeService::html($item->batch->barcode, 1, 38),
                'barcode_mini_html' => BarcodeService::html($item->batch->barcode, 1, 22),
                'qty_label' => \App\Support\ErpFormat::qty($item->qty_received).' '.$item->material->base_uom,
                'alt_label' => $item->alt_qty_received ? \App\Support\ErpFormat::qty($item->alt_qty_received, 2).' '.$item->material->alt_uom : null,
            ];
        }

        $pdf = $this->renderPdf('pdf.barcode-label', [
            'title' => 'Label Barcode '.$gr->gr_number,
            'grNumber' => $gr->gr_number,
            'labels' => $labels,
        ]);

        return $pdf->stream("LABEL-{$gr->gr_number}.pdf");
    }

    public function purchaseOrder(PurchaseOrder $po): Response
    {
        $po->load(['supplier', 'destinationLocation', 'creator', 'purchaseRequisition', 'items.material']);
        $docBarcode = BarcodeService::html($po->po_number, 1, 26);

        $pdf = $this->renderPdf('pdf.purchase-order', compact('po', 'docBarcode'));

        return $pdf->stream("{$po->po_number}.pdf");
    }

    public function outboundDelivery(OutboundDelivery $delivery): Response
    {
        $delivery->load(['fromLocation', 'toLocation', 'creator', 'pgiUser', 'items.material', 'items.batch']);
        $reference = $delivery->delivery_type === 'SO'
            ? SalesOrder::with('customer')->find($delivery->reference_id)
            : StockTransportOrder::with(['fromLocation', 'toLocation'])->find($delivery->reference_id);
        $docBarcode = BarcodeService::html($delivery->delivery_number, 1, 24);

        $itemBarcodes = [];
        foreach ($delivery->items as $di) {
            if ($di->batch) {
                $itemBarcodes[$di->id] = BarcodeService::html($di->batch->barcode, 1, 20);
            }
        }

        $pdf = $this->renderPdf('pdf.outbound-delivery', compact('delivery', 'reference', 'docBarcode', 'itemBarcodes'));

        return $pdf->stream("SJ-{$delivery->delivery_number}.pdf");
    }

    public function billingInvoice(BillingInvoice $invoice): Response
    {
        $invoice->load([
            'customer',
            'salesOrder.salesLocation',
            'salesOrder.items.material',
            'salesOrder.items.batch',
            'delivery.items.batch',
            'creator',
        ]);
        $docBarcode = BarcodeService::html($invoice->invoice_number, 1, 22);

        $pdf = $this->renderPdf('pdf.billing-invoice', compact('invoice', 'docBarcode'));

        return $pdf->stream("{$invoice->invoice_number}.pdf");
    }
}

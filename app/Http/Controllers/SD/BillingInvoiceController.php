<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\BillingInvoice;
use App\Models\OutboundDelivery;
use App\Models\SalesOrder;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingInvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = BillingInvoice::with(['salesOrder.salesLocation', 'delivery', 'customer'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Deliveries with PGI POSTED (SO only) ready for one-click VF01 Billing!
        $readyDeliveries = OutboundDelivery::with(['fromLocation', 'items.material', 'items.batch'])
            ->where('delivery_type', 'SO')
            ->where('pgi_status', 'POSTED')
            ->whereDoesntHave('billingInvoice')
            ->latest()
            ->get();

        $readySoIds = $readyDeliveries->pluck('reference_id')->filter()->unique();
        $readySoMap = $readySoIds->isNotEmpty()
            ? SalesOrder::with('customer')->whereIn('id', $readySoIds)->get()->keyBy('id')
            : collect();

        $agg = DB::selectOne("
            SELECT
                COALESCE(SUM(total_amount), 0) AS total_invoiced,
                COALESCE(SUM(paid_amount), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN total_amount > paid_amount THEN total_amount - paid_amount ELSE 0 END), 0) AS total_outstanding,
                SUM(CASE WHEN ar_status IN ('UNPAID', 'PARTIAL') THEN 1 ELSE 0 END) AS unpaid_count
            FROM billing_invoices
        ");

        $kpis = [
            'total_invoiced' => (float) ($agg->total_invoiced ?? 0),
            'total_paid' => (float) ($agg->total_paid ?? 0),
            'total_outstanding' => (float) ($agg->total_outstanding ?? 0),
            'unpaid_count' => (int) ($agg->unpaid_count ?? 0),
        ];

        return view('sd.billing.index', compact('invoices', 'readyDeliveries', 'readySoMap', 'kpis'));
    }

    public function storeFromDelivery(OutboundDelivery $delivery): RedirectResponse
    {
        if ($delivery->delivery_type !== 'SO') {
            return back()->with('error', 'Hanya Outbound Delivery untuk Sales Order (SO) yang dapat dibuatkan Billing Invoice.');
        }
        if ($delivery->pgi_status !== 'POSTED') {
            return back()->with('error', 'Lakukan Post Goods Issue (PGI) di VL01N terlebih dahulu sebelum menerbitkan Billing Invoice.');
        }
        if ($delivery->billingInvoice) {
            return redirect()->route('sd.billing.show', $delivery->billingInvoice);
        }

        $invoice = DB::transaction(function () use ($delivery) {
            $so = SalesOrder::with('customer')->lockForUpdate()->findOrFail($delivery->reference_id);
            $invDate = now()->startOfDay();
            $dueDate = $invDate->copy()->addDays((int) ($so->customer->payment_term_days ?? 0));

            $invoice = BillingInvoice::create([
                'invoice_number' => DocumentNumberService::next('INV', 'billing_invoices', 'invoice_number'),
                'so_id' => $so->id,
                'delivery_id' => $delivery->id,
                'customer_id' => $so->customer_id,
                'invoice_date' => $invDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'total_amount' => $so->total_amount,
                'paid_amount' => 0,
                'ar_status' => 'UNPAID',
                'fi_ar_posted' => true,
                'created_by' => auth()->id(),
            ]);

            $so->update(['status' => 'BILLED']);
            DocumentFlowService::updateDocStatus('SO', $so->id, 'BILLED');
            DocumentFlowService::record(
                'SO',
                $so->id,
                'BILLING',
                $invoice->invoice_number,
                $invoice->id,
                'POSTED_AR',
                'FI-AR Posted otomatis (UNPAID) — Total Rp '.number_format($invoice->total_amount, 0, ',', '.').' • Due: '.$dueDate->format('d M Y')
            );

            return $invoice;
        });

        return redirect()->route('sd.billing.show', $invoice)
            ->with('success', "VF01: Billing Invoice <strong>{$invoice->invoice_number}</strong> berhasil diterbitkan! Status piutang AR realtime: <strong>UNPAID</strong> (<code>FI-AR Posted</code>).");
    }

    public function show(BillingInvoice $invoice): View
    {
        $invoice->load([
            'customer',
            'salesOrder.salesLocation',
            'salesOrder.items.material',
            'salesOrder.items.batch',
            'delivery.items.material',
            'delivery.items.batch',
            'creator',
        ]);

        $flows = DocumentFlowService::getFlow('SO', $invoice->so_id);

        return view('sd.billing.show', compact('invoice', 'flows'));
    }

    public function recordPayment(Request $request, BillingInvoice $invoice): RedirectResponse
    {
        if ($invoice->ar_status === 'PAID') {
            return back()->with('warning', 'Invoice ini sudah lunas (PAID).');
        }

        $outstanding = $invoice->outstandingAmount();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:'.($outstanding + 1)],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($invoice, $data) {
            $invoice = BillingInvoice::lockForUpdate()->findOrFail($invoice->id);
            $newPaid = min($invoice->total_amount, round($invoice->paid_amount + (float) $data['amount'], 2));
            $isFullyPaid = ($invoice->total_amount - $newPaid) <= 1.0;

            $invoice->update([
                'paid_amount' => $isFullyPaid ? $invoice->total_amount : $newPaid,
                'ar_status' => $isFullyPaid ? 'PAID' : 'PARTIAL',
                'paid_at' => $isFullyPaid ? now() : $invoice->paid_at,
                'payment_method' => $data['payment_method'],
                'payment_notes' => $data['payment_notes'] ?? null,
            ]);

            if ($isFullyPaid) {
                $invoice->salesOrder()->update(['status' => 'PAID']);
                DocumentFlowService::updateDocStatus('SO', $invoice->so_id, 'PAID');
            }

            DocumentFlowService::record(
                'SO',
                $invoice->so_id,
                'PAYMENT',
                $invoice->invoice_number,
                $invoice->id,
                $isFullyPaid ? 'PAID' : 'PARTIAL',
                'Diterima Rp '.number_format((float) $data['amount'], 0, ',', '.')." via {$data['payment_method']}"
            );
        });

        $invoice->refresh();

        return back()->with('success', $invoice->ar_status === 'PAID'
            ? "Pelunasan penuh tercatat! Invoice <strong>{$invoice->invoice_number}</strong> kini berstatus <strong>AR: PAID (Lunas)</strong>."
            : "Pembayaran sebagian tercatat! Sisa piutang: <strong>Rp ".number_format($invoice->outstandingAmount(), 0, ',', '.').'</strong>.');
    }
}

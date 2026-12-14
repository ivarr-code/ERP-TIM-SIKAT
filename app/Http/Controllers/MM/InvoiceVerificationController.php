<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $grs = GoodsReceipt::with(['items.poItem', 'items.material', 'location'])
            ->where('gr_type', 'PO')
            ->where('qc_status', 'PASSED')
            ->latest()
            ->get();

        $poIds = $grs->pluck('reference_id')->filter()->unique();
        $poMap = $poIds->isNotEmpty()
            ? PurchaseOrder::with(['supplier', 'items'])->whereIn('id', $poIds)->get()->keyBy('id')
            : collect();

        $grIds = $grs->pluck('id');
        $matchedGrIds = $grIds->isNotEmpty()
            ? SupplierInvoice::whereIn('gr_id', $grIds)
                ->where('three_way_match_status', 'MATCHED')
                ->pluck('gr_id')
                ->flip()
            : collect();

        $grOptions = $grs->map(function ($gr) use ($poMap, $matchedGrIds) {
            $po = $poMap->get($gr->reference_id);
            if (! $po) {
                return null;
            }
            $passedItems = $gr->items->where('qc_status', 'PASSED');
            $grQty = (float) $passedItems->sum('qty_received');
            $grAmount = (float) $passedItems->sum(fn ($i) => $i->qty_received * ($i->poItem?->unit_price ?? 0));

            return [
                'gr_id' => $gr->id,
                'gr_number' => $gr->gr_number,
                'received_at' => $gr->received_at->format('d M Y'),
                'delivery_note_ref' => $gr->delivery_note_ref,
                'po_id' => $po->id,
                'po_number' => $po->po_number,
                'supplier_id' => $po->supplier_id,
                'supplier_name' => $po->supplier->name,
                'po_qty' => (float) $po->items->sum('qty_ordered'),
                'po_amount' => (float) $po->total_amount,
                'gr_qty' => round($grQty, 3),
                'gr_amount' => round($grAmount, 2),
                'already_matched' => $matchedGrIds->has($gr->id),
                'items_summary' => $passedItems->map(fn ($i) => $i->material->code.': '.$i->qty_received.' '.$i->material->base_uom.' @ Rp '.number_format($i->poItem?->unit_price ?? 0, 0, ',', '.'))->implode(', '),
            ];
        })->filter()->values();

        $invoices = SupplierInvoice::with(['purchaseOrder', 'goodsReceipt', 'supplier', 'verifier'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $selectedGrId = $request->integer('gr_id') ?: ($grOptions->firstWhere('already_matched', false)['gr_id'] ?? null);
        $highlightId = $request->integer('highlight') ?: null;

        return view('mm.miro.index', compact('grOptions', 'invoices', 'selectedGrId', 'highlightId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gr_id' => ['required', 'exists:goods_receipts,id'],
            'supplier_invoice_no' => ['required', 'string', 'max:80'],
            'invoice_date' => ['required', 'date'],
            'invoiced_qty' => ['required', 'numeric', 'gt:0'],
            'invoiced_amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $invoice = DB::transaction(function () use ($data) {
            $gr = GoodsReceipt::with('items.poItem')->where('gr_type', 'PO')->findOrFail($data['gr_id']);
            $po = PurchaseOrder::with(['items', 'supplier', 'purchaseRequisition'])->findOrFail($gr->reference_id);

            $passedItems = $gr->items->where('qc_status', 'PASSED');
            $grQty = round((float) $passedItems->sum('qty_received'), 3);
            $grAmount = round((float) $passedItems->sum(fn ($i) => $i->qty_received * ($i->poItem?->unit_price ?? 0)), 2);
            $poQty = round((float) $po->items->sum('qty_ordered'), 3);
            $poAmount = round((float) $po->total_amount, 2);

            $invQty = round((float) $data['invoiced_qty'], 3);
            $invAmount = round((float) $data['invoiced_amount'], 2);

            $discrepancies = [];
            if (abs($invQty - $grQty) > 0.001) {
                $diffQty = round($invQty - $grQty, 3);
                $discrepancies[] = "Selisih Qty: Invoice ({$invQty}) ≠ GR Diterima ({$grQty}) [selisih {$diffQty}]";
            }
            if ($invQty > $poQty + 0.001) {
                $discrepancies[] = "Qty Invoice ({$invQty}) melebihi Qty PO ({$poQty})";
            }
            if (abs($invAmount - $grAmount) > 1.0) {
                $diffAmt = $invAmount - $grAmount;
                $discrepancies[] = 'Selisih Nilai: Invoice (Rp '.number_format($invAmount, 0, ',', '.').') ≠ Nilai GR×Harga PO (Rp '.number_format($grAmount, 0, ',', '.').') [selisih Rp '.number_format($diffAmt, 0, ',', '.').']';
            }

            $isMatched = empty($discrepancies);

            $inv = SupplierInvoice::create([
                'invoice_number' => DocumentNumberService::next('MIRO', 'supplier_invoices', 'invoice_number'),
                'supplier_invoice_no' => trim($data['supplier_invoice_no']),
                'po_id' => $po->id,
                'gr_id' => $gr->id,
                'supplier_id' => $po->supplier_id,
                'invoice_date' => $data['invoice_date'],
                'invoiced_qty' => $invQty,
                'invoiced_amount' => $invAmount,
                'po_qty' => $poQty,
                'po_amount' => $poAmount,
                'gr_qty' => $grQty,
                'gr_amount' => $grAmount,
                'three_way_match_status' => $isMatched ? 'MATCHED' : 'MISMATCH',
                'mismatch_reason' => $isMatched ? null : implode(' | ', $discrepancies),
                'fi_ap_status' => $isMatched ? 'POSTED_AP' : 'PENDING',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            if ($isMatched) {
                // Close PO if fully received & total matched invoiced qty >= ordered qty
                $totalMatchedQty = SupplierInvoice::where('po_id', $po->id)
                    ->where('three_way_match_status', 'MATCHED')
                    ->sum('invoiced_qty');
                if ($po->status === 'RECEIVED' && $totalMatchedQty >= $poQty - 0.001) {
                    $po->update(['status' => 'CLOSED']);
                    DocumentFlowService::updateDocStatus('PO', $po->id, 'CLOSED');
                }

                DocumentFlowService::record('PO', $po->id, 'MIRO', $inv->invoice_number, $inv->id, 'POSTED_AP', "3-Way Match OK (Faktur {$inv->supplier_invoice_no}) — FI-AP Posted");
                if ($po->pr_id) {
                    DocumentFlowService::record('PR', $po->pr_id, 'MIRO', $inv->invoice_number, $inv->id, 'POSTED_AP', '3-Way Match OK — FI-AP Posted');
                }
            } else {
                DocumentFlowService::record('PO', $po->id, 'MIRO', $inv->invoice_number, $inv->id, 'MISMATCH', 'DIBLOKIR FI-AP: '.$inv->mismatch_reason);
            }

            return $inv;
        });

        if ($invoice->three_way_match_status === 'MATCHED') {
            return redirect()->route('mm.miro.index', ['highlight' => $invoice->id])
                ->with('success', "3-Way Match <strong>MATCHED</strong>! Invoice <strong>{$invoice->invoice_number}</strong> lolos verifikasi PO vs GR vs Faktur dan otomatis berstatus <strong>FI: POSTED_AP</strong>.");
        }

        return redirect()->route('mm.miro.index', ['highlight' => $invoice->id])
            ->with('error', "3-Way Match GAGAL (MISMATCH) — Posting FI-AP DIBLOKIR untuk {$invoice->invoice_number}! {$invoice->mismatch_reason}");
    }

    public function markPaid(SupplierInvoice $invoice): RedirectResponse
    {
        if ($invoice->three_way_match_status !== 'MATCHED') {
            return back()->with('error', 'Invoice berstatus MISMATCH tidak dapat dibayar sebelum lolos 3-Way Match!');
        }

        $invoice->update(['fi_ap_status' => 'PAID']);
        DocumentFlowService::updateDocStatus('MIRO', $invoice->id, 'PAID');

        return back()->with('success', "Status AP Invoice <strong>{$invoice->invoice_number}</strong> diperbarui menjadi <strong>PAID (Lunas)</strong>.");
    }
}

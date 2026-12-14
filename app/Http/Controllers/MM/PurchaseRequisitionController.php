<?php

namespace App\Http\Controllers\MM;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Material;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Services\DocumentFlowService;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseRequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $query = PurchaseRequisition::with(['items.material', 'requestLocation', 'requester', 'approver', 'sourceSalesOrder', 'purchaseOrder']);

        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('status', $request->status);
        }

        $requisitions = $query->latest()->paginate(20)->withQueryString();

        $grouped = PurchaseRequisition::query()
            ->select('status', DB::raw('COUNT(*) AS cnt'))
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $counts = [
            'ALL' => (int) $grouped->sum(),
            'PENDING_APPROVAL' => (int) ($grouped['PENDING_APPROVAL'] ?? 0),
            'RELEASED' => (int) ($grouped['RELEASED'] ?? 0),
            'CONVERTED_TO_PO' => (int) ($grouped['CONVERTED_TO_PO'] ?? 0),
            'REJECTED' => (int) ($grouped['REJECTED'] ?? 0),
        ];

        return view('mm.pr.index', compact('requisitions', 'counts'));
    }

    public function create(Request $request): View
    {
        $locations = Location::orderBy('id')->get();
        $materials = Material::orderBy('type')->orderBy('code')->get();
        $prefillMaterialId = $request->integer('material_id') ?: null;
        $prefillSource = in_array($request->string('source_type')->toString(), ['MANUAL', 'LOW_STOCK'], true)
            ? $request->string('source_type')->toString()
            : 'MANUAL';

        return view('mm.pr.create', compact('locations', 'materials', 'prefillMaterialId', 'prefillSource'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'request_location_id' => ['required', 'exists:locations,id'],
            'source_type' => ['required', 'in:MANUAL,LOW_STOCK'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:submit,draft'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'exists:materials,id'],
            'items.*.qty_requested' => ['required', 'numeric', 'gt:0'],
            'items.*.alt_qty_requested' => ['nullable', 'numeric', 'gte:0'],
            'items.*.estimated_price' => ['required', 'numeric', 'gte:0'],
            'items.*.required_date' => ['nullable', 'date'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $pr = DB::transaction(function () use ($data) {
            $status = ($data['submit_action'] ?? 'submit') === 'draft' ? 'DRAFT' : 'PENDING_APPROVAL';
            $pr = PurchaseRequisition::create([
                'pr_number' => DocumentNumberService::next('PR', 'purchase_requisitions', 'pr_number'),
                'source_type' => $data['source_type'],
                'request_location_id' => $data['request_location_id'],
                'status' => $status,
                'requested_by' => auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $row) {
                $material = Material::findOrFail($row['material_id']);
                PrItem::create([
                    'pr_id' => $pr->id,
                    'material_id' => $material->id,
                    'qty_requested' => $row['qty_requested'],
                    'alt_qty_requested' => $material->has_dual_uom && isset($row['alt_qty_requested']) && $row['alt_qty_requested'] !== ''
                        ? (float) $row['alt_qty_requested']
                        : null,
                    'estimated_price' => $row['estimated_price'],
                    'required_date' => $row['required_date'] ?? now()->addDays(7)->toDateString(),
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            DocumentFlowService::record(
                'PR',
                $pr->id,
                'PR',
                $pr->pr_number,
                $pr->id,
                $status,
                'Dibuat oleh '.auth()->user()->name.' ('.count($data['items']).' item)'
            );

            return $pr;
        });

        return redirect()->route('mm.pr.show', $pr)
            ->with('success', "Purchase Requisition <strong>{$pr->pr_number}</strong> berhasil dibuat dengan status <strong>{$pr->status}</strong>.");
    }

    public function show(PurchaseRequisition $pr): View
    {
        $pr->load(['items.material', 'requestLocation', 'requester', 'approver', 'sourceSalesOrder', 'purchaseOrder']);
        $flows = DocumentFlowService::getFlow('PR', $pr->id);

        return view('mm.pr.show', compact('pr', 'flows'));
    }

    public function submit(PurchaseRequisition $pr): RedirectResponse
    {
        if ($pr->status !== 'DRAFT') {
            return back()->with('error', 'Hanya PR berstatus DRAFT yang dapat diajukan.');
        }

        DB::transaction(function () use ($pr) {
            $pr->update(['status' => 'PENDING_APPROVAL']);
            DocumentFlowService::updateDocStatus('PR', $pr->id, 'PENDING_APPROVAL');
        });

        return back()->with('success', "PR <strong>{$pr->pr_number}</strong> berhasil diajukan ke Manager (ME54N).");
    }

    public function approve(PurchaseRequisition $pr): RedirectResponse
    {
        if ($pr->status !== 'PENDING_APPROVAL') {
            return back()->with('error', 'PR ini tidak dalam status menunggu persetujuan.');
        }

        DB::transaction(function () use ($pr) {
            $pr->update([
                'status' => 'RELEASED',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            DocumentFlowService::updateDocStatus('PR', $pr->id, 'RELEASED');
        });

        return back()->with('success', "ME54N: PR <strong>{$pr->pr_number}</strong> telah <strong>RELEASED / DISETUJUI</strong> oleh ".auth()->user()->name.'. Siap dikonversi menjadi Purchase Order (ME21N).');
    }

    public function reject(Request $request, PurchaseRequisition $pr): RedirectResponse
    {
        if ($pr->status !== 'PENDING_APPROVAL') {
            return back()->with('error', 'PR ini tidak dalam status menunggu persetujuan.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($pr, $data) {
            $pr->update([
                'status' => 'REJECTED',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);

            DocumentFlowService::updateDocStatus('PR', $pr->id, 'REJECTED');
        });

        return back()->with('warning', "PR <strong>{$pr->pr_number}</strong> ditolak: {$data['rejection_reason']}");
    }
}

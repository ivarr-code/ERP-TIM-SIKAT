<?php

namespace App\Http\Controllers\SD;

use App\Http\Controllers\Controller;
use App\Models\DocumentFlow;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentFlowController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->string('type', 'ALL')->toString();
        $q = trim($request->string('q', '')->toString());

        $query = DocumentFlow::query();
        if (in_array($type, ['SO', 'STO', 'PO', 'PR'], true)) {
            $query->where('root_type', $type);
        }
        if ($q !== '') {
            $matchingRoots = DocumentFlow::where('doc_number', 'like', "%{$q}%")
                ->orWhere('notes', 'like', "%{$q}%")
                ->get(['root_type', 'root_id'])
                ->unique(fn ($r) => $r->root_type.'-'.$r->root_id);

            $query->where(function ($sub) use ($matchingRoots) {
                if ($matchingRoots->isEmpty()) {
                    $sub->whereRaw('1 = 0');

                    return;
                }
                foreach ($matchingRoots as $mr) {
                    $sub->orWhere(fn ($inner) => $inner->where('root_type', $mr->root_type)->where('root_id', $mr->root_id));
                }
            });
        }

        $grouped = $query->orderByDesc('updated_at')
            ->orderBy('step_order')
            ->get()
            ->groupBy(fn ($f) => $f->root_type.'#'.$f->root_id)
            ->map(function ($items) {
                $sorted = $items->sortBy(['step_order', 'id'])->values();
                $first = $sorted->first();

                return [
                    'root_type' => $first->root_type,
                    'root_id' => $first->root_id,
                    'root_number' => $first->doc_number,
                    'latest_status' => $sorted->last()->status,
                    'latest_at' => $sorted->last()->created_at,
                    'flows' => $sorted,
                ];
            })
            ->sortByDesc('latest_at')
            ->values();

        return view('sd.docflow.index', compact('grouped', 'type', 'q'));
    }
}

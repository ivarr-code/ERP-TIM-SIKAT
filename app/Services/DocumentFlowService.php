<?php

namespace App\Services;

use App\Models\DocumentFlow;
use Illuminate\Support\Collection;

class DocumentFlowService
{
    public static function record(
        string $rootType,
        int $rootId,
        string $docType,
        string $docNumber,
        int $docId,
        string $status,
        ?string $notes = null
    ): DocumentFlow {
        $nextStep = ((int) DocumentFlow::where('root_type', $rootType)
            ->where('root_id', $rootId)
            ->max('step_order')) + 1;

        return DocumentFlow::create([
            'root_type' => $rootType,
            'root_id' => $rootId,
            'step_order' => $nextStep,
            'doc_type' => $docType,
            'doc_number' => $docNumber,
            'doc_id' => $docId,
            'status' => $status,
            'notes' => $notes,
        ]);
    }

    public static function getFlow(string $rootType, int $rootId): Collection
    {
        return DocumentFlow::where('root_type', $rootType)
            ->where('root_id', $rootId)
            ->orderBy('step_order')
            ->orderBy('id')
            ->get();
    }

    public static function updateDocStatus(string $docType, int $docId, string $status): void
    {
        DocumentFlow::where('doc_type', $docType)
            ->where('doc_id', $docId)
            ->update(['status' => $status]);
    }
}

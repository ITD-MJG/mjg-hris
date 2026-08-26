<?php

namespace App\Observers;

use App\Models\Document;
use App\Services\AuditService;

class DocumentObserver
{
    public function __construct(private AuditService $audit)
    {
    }

    /**
     * Audit document creation (R12).
     */
    public function created(Document $document): void
    {
        $this->audit->log(
            'created',
            'Document',
            $document->id,
            null,
            [
                'employee_id' => $document->employee_id,
                'title' => $document->title,
                'type' => $document->type,
                'tags' => $document->tags,
            ]
        );
    }

    /**
     * Audit document deletion (R12).
     */
    public function deleted(Document $document): void
    {
        $this->audit->log('deleted', 'Document', $document->id, [
            'employee_id' => $document->employee_id,
            'title' => $document->title,
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;

class DocumentVersionService
{
    /**
     * Create a new immutable version row for a document from a just-uploaded
     * file path and promote it to the current version (R17).
     */
    public function promote(Document $document, ?string $storagePath, ?string $originalName = null): ?DocumentVersion
    {
        if (! filled($storagePath)) {
            return null;
        }

        $version = DocumentVersion::create([
            'document_id' => $document->id,
            'storage_path' => $storagePath,
            'original_name' => $originalName ?? basename($storagePath),
            'uploaded_by' => auth()->id(),
        ]);

        $document->update(['current_version_id' => $version->id]);

        return $version;
    }
}

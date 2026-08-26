<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\DB;

class DocumentVersionService
{
    /**
     * Create a new immutable version row for a document from a just-uploaded
     * file path and promote it to the current version (R17).
     *
     * Wrapped in a transaction so the version row and the document head stay
     * consistent; a failure rolls back both.
     */
    public function promote(Document $document, ?string $storagePath, ?string $originalName = null): ?DocumentVersion
    {
        if (! filled($storagePath)) {
            return null;
        }

        return DB::transaction(function () use ($document, $storagePath, $originalName) {
            $version = DocumentVersion::create([
                'document_id' => $document->id,
                'storage_path' => $storagePath,
                'original_name' => $originalName ?? basename($storagePath),
                'uploaded_by' => auth()->id(),
            ]);

            $document->update(['current_version_id' => $version->id]);

            return $version;
        });
    }
}

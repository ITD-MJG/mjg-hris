<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use Illuminate\Support\Facades\Storage;

class DocumentDownloadController extends Controller
{
    /**
     * Stream a specific document version after a policy check (R8, R13).
     * Documents live on the private 'documents' disk and are never served
     * from the public webroot.
     */
    public function __invoke(DocumentVersion $version)
    {
        $user = auth()->user();

        // Terminated/deactivated users must not retain document access even
        // with a still-valid session (R23). The 'auth' middleware alone does
        // not revoke their session.
        if (! $user || ! $user->is_active) {
            abort(403);
        }

        $document = $version->document;

        if (! $user->can('view', $document)) {
            abort(403);
        }

        $disk = Storage::disk('documents');

        if (! $disk->exists($version->storage_path)) {
            abort(404);
        }

        return $disk->download($version->storage_path, $version->original_name);
    }
}

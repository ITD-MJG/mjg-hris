<?php

namespace App\Services;

use App\Models\ContractDraft;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Turns a ContractDraft into a stored, downloadable PKWT.
 *
 * The generated file becomes a real Document owned by the draft, so it
 * inherits the existing versioning, policy-gated download route, and audit
 * logging rather than needing a parallel pipeline.
 */
class ContractGenerator
{
    /**
     * Storage directory for generated contracts on the private 'documents' disk.
     */
    private const DIRECTORY = 'contracts';

    public function __construct(
        private PkwtTemplateRenderer $renderer,
        private DocumentVersionService $versions,
    ) {}

    /**
     * Render the draft's PKWT, store it, and attach it as the draft's document.
     *
     * Re-running regenerates the file and adds a new version, so a corrected
     * draft keeps its history instead of overwriting the issued contract.
     */
    public function generate(ContractDraft $draft): DocumentVersion
    {
        if (! $draft->isReadyToGenerate()) {
            throw new RuntimeException(
                'This contract draft is incomplete. Fill in every party and term field before generating.'
            );
        }

        $filename = $this->filename($draft);
        $path = self::DIRECTORY.'/'.$filename;

        // Render before touching the database: a template failure must not
        // leave a half-created document behind.
        $contents = $this->renderer->render($draft);

        return DB::transaction(function () use ($draft, $path, $filename, $contents) {
            Storage::disk('documents')->put($path, $contents);

            $document = $draft->document ?? $this->createDocument($draft);

            $version = $this->versions->promote($document, $path, $filename);

            if ($version === null) {
                throw new RuntimeException('Failed to store the generated PKWT version.');
            }

            $draft->forceFill([
                'document_id' => $document->id,
                'status' => ContractDraft::STATUS_GENERATED,
            ])->save();

            return $version;
        });
    }

    /**
     * A Document to hold the generated file. It carries no employee until the
     * candidate is onboarded.
     */
    private function createDocument(ContractDraft $draft): Document
    {
        return Document::create([
            'employee_id' => $draft->employee_id,
            'title' => $this->title($draft),
            'type' => 'contract',
            'tags' => ['pkwt', 'contract'],
            'current_version_id' => null,
        ]);
    }

    private function title(ContractDraft $draft): string
    {
        return 'PKWT - '.$draft->full_name.' - '.$draft->nomor;
    }

    /**
     * Filesystem-safe name, e.g. "PKWT_Fuad_Fahmi_Firdaus_020-PKWT-MJG-IX-2026.docx".
     */
    private function filename(ContractDraft $draft): string
    {
        $name = preg_replace('/[^A-Za-z0-9]+/', '_', $draft->full_name) ?? '';
        $nomor = preg_replace('/[^A-Za-z0-9]+/', '-', $draft->nomor) ?? '';

        return trim('PKWT_'.$name.'_'.$nomor, '_').'.docx';
    }
}

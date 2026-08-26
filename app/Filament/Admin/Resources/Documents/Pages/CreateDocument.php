<?php

namespace App\Filament\Admin\Resources\Documents\Pages;

use App\Filament\Admin\Resources\Documents\DocumentResource;
use App\Services\DocumentVersionService;
use Filament\Resources\Pages\CreateRecord;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    protected function afterSave(): void
    {
        $data = $this->form->getState();
        $file = $data['file'] ?? null;

        if (is_array($file)) {
            $file = $file[0] ?? null;
        }

        $originalNames = $data['original_filename'] ?? [];
        $originalName = is_array($originalNames) ? ($originalNames[0] ?? null) : $originalNames;

        app(DocumentVersionService::class)
            ->promote($this->getRecord(), $file, $originalName);
    }
}

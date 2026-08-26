<?php

namespace App\Filament\Admin\Resources\Documents\Pages;

use App\Filament\Admin\Resources\Documents\DocumentResource;
use App\Services\DocumentVersionService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * When a new file is uploaded during edit, promote it to a new version
     * instead of overwriting the existing one (R17).
     */
    protected function afterSave(): void
    {
        $data = $this->form->getState();
        $file = $data['file'] ?? null;

        if (is_array($file)) {
            $file = $file[0] ?? null;
        }

        if (! filled($file)) {
            return;
        }

        $originalNames = $data['original_filename'] ?? [];
        $originalName = is_array($originalNames) ? ($originalNames[0] ?? null) : $originalNames;

        app(DocumentVersionService::class)
            ->promote($this->getRecord(), $file, $originalName);
    }
}

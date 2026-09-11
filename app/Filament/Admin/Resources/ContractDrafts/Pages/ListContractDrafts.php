<?php

namespace App\Filament\Admin\Resources\ContractDrafts\Pages;

use App\Filament\Admin\Resources\ContractDrafts\ContractDraftResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListContractDrafts extends ListRecords
{
    protected static string $resource = ContractDraftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

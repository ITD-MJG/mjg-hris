<?php

namespace App\Filament\Admin\Resources\ContractDrafts;

use App\Filament\Admin\Resources\ContractDrafts\Pages\CreateContractDraft;
use App\Filament\Admin\Resources\ContractDrafts\Pages\EditContractDraft;
use App\Filament\Admin\Resources\ContractDrafts\Pages\ListContractDrafts;
use App\Filament\Admin\Resources\ContractDrafts\Schemas\ContractDraftForm;
use App\Filament\Admin\Resources\ContractDrafts\Tables\ContractDraftsTable;
use App\Models\ContractDraft;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ContractDraftResource extends Resource
{
    protected static ?string $model = ContractDraft::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Organization';

    protected static ?string $navigationLabel = 'Contract Drafts';

    protected static ?string $modelLabel = 'contract draft';

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function form(Schema $schema): Schema
    {
        return ContractDraftForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContractDraftsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContractDrafts::route('/'),
            'create' => CreateContractDraft::route('/create'),
            'edit' => EditContractDraft::route('/{record}/edit'),
        ];
    }
}

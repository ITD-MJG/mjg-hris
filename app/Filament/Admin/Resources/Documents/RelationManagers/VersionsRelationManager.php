<?php

namespace App\Filament\Admin\Resources\Documents\RelationManagers;

use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('id')
                    ->label('Version')
                    ->sortable(),
                TextColumn::make('original_name')
                    ->label('File'),
                TextColumn::make('created_at')
                    ->label('Uploaded at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('uploader.name')
                    ->label('Uploaded by'),
            ])
            ->recordActions([
                \Filament\Tables\Actions\Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record) => route('documents.download', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}

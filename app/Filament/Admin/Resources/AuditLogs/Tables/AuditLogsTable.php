<?php

namespace App\Filament\Admin\Resources\AuditLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable(),
                TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('entity_type')
                    ->label('Entity'),
                TextColumn::make('entity_id')
                    ->label('Record ID')
                    ->numeric(),
                TextColumn::make('before')
                    ->label('Changes')
                    ->formatStateUsing(function (?array $state, $record) {
                        if (empty($state)) {
                            return '—';
                        }
                        $parts = [];
                        foreach ($state as $k => $v) {
                            $parts[] = "{$k}: ".(is_array($v) ? json_encode($v) : ($v ?? 'null'));
                        }

                        return implode(', ', $parts);
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('entity_type'),
                SelectFilter::make('action'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

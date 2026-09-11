<?php

namespace App\Filament\Admin\Resources\ContractDrafts\Tables;

use App\Models\ContractDraft;
use App\Services\ContractGenerator;
use App\Services\ContractOnboardingService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class ContractDraftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor')
                    ->label('Contract number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label('Candidate')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position_name')
                    ->label('Jabatan')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('department_name')
                    ->label('Departemen')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('work_pattern')
                    ->label('Work pattern')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ContractDraft::WORK_PATTERNS[$state] ?? $state),
                TextColumn::make('start_date')
                    ->label('Start')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('End')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ContractDraft::STATUS_GENERATED => 'info',
                        ContractDraft::STATUS_ONBOARDED => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => ContractDraft::STATUSES[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ContractDraft::STATUSES),
                SelectFilter::make('work_pattern')
                    ->label('Work pattern')
                    ->options(ContractDraft::WORK_PATTERNS),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                self::generateAction(),
                self::downloadAction(),
                self::onboardAction(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Render the draft into a PKWT file. Available while the terms are
     * complete; re-running issues a new version of the same document.
     */
    private static function generateAction(): Action
    {
        return Action::make('generate')
            ->label('Generate PKWT')
            ->icon('heroicon-o-document-arrow-down')
            ->requiresConfirmation()
            ->modalHeading('Generate PKWT')
            ->modalDescription('This renders the contract from the current draft. Running it again issues a new version.')
            ->visible(fn (ContractDraft $record): bool => $record->isReadyToGenerate())
            ->action(function (ContractDraft $record): void {
                try {
                    app(ContractGenerator::class)->generate($record);
                } catch (Throwable $exception) {
                    Notification::make()
                        ->title('Could not generate the PKWT')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('PKWT generated')
                    ->success()
                    ->send();
            });
    }

    /**
     * Download the generated file through the policy-gated route.
     */
    private static function downloadAction(): Action
    {
        return Action::make('download')
            ->label('Download')
            ->icon('heroicon-o-arrow-down-tray')
            ->visible(fn (ContractDraft $record): bool => $record->document?->currentVersion !== null)
            ->url(fn (ContractDraft $record) => route('documents.download', $record->document->currentVersion))
            ->openUrlInNewTab();
    }

    /**
     * Promote the candidate to an employee and attach the contract to them.
     */
    private static function onboardAction(): Action
    {
        return Action::make('onboard')
            ->label('Onboard')
            ->icon('heroicon-o-user-plus')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Onboard candidate')
            ->modalDescription('Creates the employee record from this contract and links the generated PKWT to them.')
            ->visible(fn (ContractDraft $record): bool => $record->status === ContractDraft::STATUS_GENERATED
                && $record->employee_id === null)
            ->action(function (ContractDraft $record): void {
                try {
                    $employee = app(ContractOnboardingService::class)->onboard($record);
                } catch (Throwable $exception) {
                    Notification::make()
                        ->title('Could not onboard the candidate')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Candidate onboarded')
                    ->body("{$employee->full_name} now has an employee record.")
                    ->success()
                    ->send();
            });
    }
}

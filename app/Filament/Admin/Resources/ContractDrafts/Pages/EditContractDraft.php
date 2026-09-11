<?php

namespace App\Filament\Admin\Resources\ContractDrafts\Pages;

use App\Filament\Admin\Resources\ContractDrafts\ContractDraftResource;
use App\Models\ContractDraft;
use App\Services\ContractGenerator;
use App\Services\ContractOnboardingService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;

class EditContractDraft extends EditRecord
{
    protected static string $resource = ContractDraftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Generate PKWT')
                ->icon('heroicon-o-document-arrow-down')
                ->requiresConfirmation()
                ->modalDescription('This renders the contract from the current draft. Running it again issues a new version.')
                ->visible(fn (): bool => $this->getRecord()->isReadyToGenerate())
                ->action(function (): void {
                    /** @var ContractDraft $draft */
                    $draft = $this->getRecord();

                    try {
                        app(ContractGenerator::class)->generate($draft);
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Could not generate the PKWT')
                            ->body($exception->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()->title('PKWT generated')->success()->send();
                }),

            Action::make('download')
                ->label('Download PKWT')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => $this->getRecord()->document?->currentVersion !== null)
                ->url(fn () => route('documents.download', $this->getRecord()->document->currentVersion))
                ->openUrlInNewTab(),

            Action::make('onboard')
                ->label('Onboard')
                ->icon('heroicon-o-user-plus')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription('Creates the employee record from this contract and links the generated PKWT to them.')
                ->visible(fn (): bool => $this->getRecord()->status === ContractDraft::STATUS_GENERATED
                    && $this->getRecord()->employee_id === null)
                ->action(function (): void {
                    try {
                        $employee = app(ContractOnboardingService::class)->onboard($this->getRecord());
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
                }),

            DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\Departments\Actions;

use App\Models\Department;
use App\Services\ReferenceImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ImportDepartmentsAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'importDepartments';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Import Departments')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->modalHeading('Import Departments')
            ->modalDescription('Import department records from an Excel or CSV file. Duplicates are detected and excluded.')
            ->modalSubmitActionLabel('Import')
            ->schema([
                FileUpload::make('file')
                    ->label('Excel / CSV file')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'application/vnd.ms-excel',
                        'text/plain',
                    ])
                    ->disk('local')
                    ->directory('imports')
                    ->preserveFilenames()
                    ->required(),
            ])
            ->action(function (array $data): void {
                $file = $data['file'] ?? null;
                if (is_array($file)) {
                    $file = $file[0] ?? null;
                }

                if (! $file) {
                    Notification::make()->danger()->title('Please upload a file first.')->send();

                    return;
                }

                $service = app(ReferenceImportService::class);
                $path = Storage::disk('local')->path($file);

                $preview = $service->preview(Department::class, 'Department', $path);

                if (! empty($preview['errors'])) {
                    Notification::make()
                        ->danger()
                        ->title('Import failed')
                        ->body(implode(' ', $preview['errors']))
                        ->send();

                    return;
                }

                if ($preview['rows']->isEmpty()) {
                    Notification::make()
                        ->danger()
                        ->title('Nothing to import')
                        ->body('All rows were duplicates of existing departments.')
                        ->send();

                    return;
                }

                try {
                    $created = $service->commit(Department::class, 'Department', $preview['rows']);
                } catch (\Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->title('Import failed')
                        ->body('The import was rolled back: '.$e->getMessage().' No records were committed.')
                        ->send();

                    return;
                }

                $body = "Imported {$created} record(s). "
                    .($preview['duplicates'] ? "Excluded {$preview['duplicates']} duplicate(s). " : '');

                Notification::make()
                    ->success()
                    ->title('Import complete')
                    ->body($body)
                    ->send();
            });
    }
}

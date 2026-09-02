<?php

namespace App\Filament\Admin\Resources\Employees\Actions;

use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DepartmentPositionService;
use App\Services\ImportPreviewService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ImportEmployeesAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'importEmployees';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Import Employees')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->modalHeading('Import Employees')
            ->modalDescription('Import employee records and login accounts from an Excel or CSV file. Duplicates are detected and excluded.')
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

                // Parse + flag duplicates/unmappable rows (maatwebsite/excel).
                $preview = app(ImportPreviewService::class)->preview(
                    Storage::disk('local')->path($file),
                );

                $rows = collect($preview['rows'] ?? []);
                $duplicates = collect($preview['duplicates'] ?? []);
                $unmappable = collect($preview['unmappable'] ?? []);

                if (! empty($preview['errors'])) {
                    Notification::make()
                        ->danger()
                        ->title('Import failed')
                        ->body(implode(' ', $preview['errors']))
                        ->send();

                    return;
                }

                if ($rows->isEmpty()) {
                    Notification::make()
                        ->danger()
                        ->title('Nothing to import')
                        ->body('No valid rows were found. Check the file and try again.')
                        ->send();

                    return;
                }

                // Commit valid rows atomically (reuses the two-phase confirm flow).
                $employeeRole = Role::findOrCreate('employee');
                $audit = app(AuditService::class);
                $deptPos = app(DepartmentPositionService::class);
                $created = 0;
                $credentials = [];

                try {
                    DB::transaction(function () use (&$created, &$credentials, $rows, $employeeRole, $audit, $deptPos) {
                        foreach ($rows as $row) {
                            $department = $deptPos->resolveDepartment($row['department']);

                            $employee = Employee::create([
                                'full_name' => $row['full_name'],
                                'email' => $row['email'],
                                'phone' => $row['phone'],
                                'department_id' => $department?->id,
                                'position_id' => $deptPos->resolvePosition($row['position'], $department)?->id,
                                'hire_date' => $row['hire_date'],
                                'employment_status' => $row['employment_status'] ?? Employee::STATUS_ACTIVE,
                            ]);

                            // Create a login account with a temporary credential (R15).
                            if ($row['email']) {
                                $tempPassword = Str::random(12);
                                $user = User::create([
                                    'name' => $row['full_name'],
                                    'email' => $row['email'],
                                    'password' => $tempPassword,
                                    'is_active' => $employee->employment_status !== Employee::STATUS_TERMINATED,
                                ]);
                                $user->assignRole($employeeRole);
                                $employee->update(['user_id' => $user->id]);
                                $credentials[] = ['email' => $user->email, 'password' => $tempPassword];
                            }

                            $audit->log('created', 'Employee', $employee->id, null, $row);
                            $created++;
                        }
                    });
                } catch (\Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->title('Import failed')
                        ->body('The import was rolled back: '.$e->getMessage().' No records were committed.')
                        ->send();

                    return;
                }

                // Temporary credentials are not stored or delivered via email by
                // default; the admin must share them out-of-band to the employee.
                session()->flash('import_credentials', $credentials);

                $body = "Imported {$created} record(s). "
                    .($duplicates->count() ? "Excluded {$duplicates->count()} duplicate(s). " : '')
                    .($unmappable->count() ? "Skipped {$unmappable->count()} invalid row(s). " : '')
                    .'New accounts are ready; share temporary credentials with each employee.';

                Notification::make()
                    ->success()
                    ->title('Import complete')
                    ->body($body)
                    ->send();
            });
    }
}

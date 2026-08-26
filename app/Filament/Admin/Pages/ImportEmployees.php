<?php

namespace App\Filament\Admin\Pages;

use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ImportPreviewService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ImportEmployees extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.admin.pages.import-employees';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $title = 'Import Employees';

    public array $preview = [];

    public bool $hasFile = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('file')
                    ->label('Excel / CSV file')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/vnd.ms-excel', 'text/plain'])
                    ->disk('local')
                    ->directory('imports')
                    ->preserveFilenames()
                    ->required(),
            ]);
    }

    /**
     * Phase 1: preview the file — parse, flag duplicates, collect unmappable.
     */
    public function preview(): void
    {
        $state = $this->form->getState();
        $file = $state['file'] ?? null;
        if (is_array($file)) {
            $file = $file[0] ?? null;
        }

        if (! $file) {
            Notification::make()->danger()->title('Please upload a file first.')->send();

            return;
        }

        $path = Storage::disk('local')->path($file);
        $this->preview = app(ImportPreviewService::class)->preview($path);
        $this->hasFile = true;
    }

    /**
     * Phase 2: confirm and commit records + login accounts (R15).
     * Runs atomically; an error rolls back the whole batch.
     */
    public function confirm(): void
    {
        $employeeRole = Role::findOrCreate('employee');
        $audit = app(AuditService::class);
        $created = 0;
        $credentials = [];

        try {
            DB::transaction(function () use (&$created, &$credentials, $employeeRole, $audit) {
                foreach (collect($this->preview['rows'] ?? []) as $row) {
                    $employee = Employee::create([
                        'full_name' => $row['full_name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'department' => $row['department'],
                        'position' => $row['position'],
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
            $this->preview = [];
            $this->hasFile = false;
            $this->form->fill();

            Notification::make()
                ->danger()
                ->title('Import failed')
                ->body('The import was rolled back: '.$e->getMessage().' No records were committed.')
                ->send();

            return;
        }

        $this->preview = [];
        $this->hasFile = false;
        $this->form->fill();

        // Temporary credentials are not stored or delivered via email by
        // default (email is behind the SMTP flag). Admin must share them
        // out-of-band; accounts are provisioned and ready to log in.
        session()->flash('import_credentials', $credentials);

        Notification::make()
            ->success()
            ->title("Imported {$created} employee record(s).")
            ->body('Duplicates were excluded. New accounts are ready; share temporary credentials with each employee.')
            ->send();
    }

    public function resetImport(): void
    {
        $this->preview = [];
        $this->hasFile = false;
        $this->form->fill();
    }
}

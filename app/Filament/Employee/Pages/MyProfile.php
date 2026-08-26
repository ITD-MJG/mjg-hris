<?php

namespace App\Filament\Employee\Pages;

use App\Models\Employee;
use App\Models\User;
use App\Notifications\EmployeeProfileUpdated;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class MyProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.employee.pages.my-profile';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $title = 'My Profile';

    public function mount(): void
    {
        $this->form->fill($this->employee?->only(Employee::EMPLOYEE_EDITABLE_FIELDS) ?? []);
    }

    public function getEmployeeProperty(): ?Employee
    {
        return auth()->user()?->employee;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->email(),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('emergency_contact'),
                FileUpload::make('photo_path')
                    ->image()
                    ->directory('employee-photos'),
            ]);
    }

    public function save(): void
    {
        $employee = $this->employee;

        if (! $employee) {
            Notification::make()->danger()->title('No employee record linked to your account.')->send();

            return;
        }

        if (! auth()->user()->can('update', $employee)) {
            abort(403);
        }

        $state = $this->form->getState();

        // Enforce the field allowlist at the authorization layer (R10), not
        // merely by which form widgets are rendered.
        $submitted = array_keys($state);
        if (! auth()->user()->can('updateFields', $employee, $submitted)) {
            abort(403);
        }

        $employee->update($state);

        // Notify admins/HR of the self-service profile change (R19).
        $changes = $employee->getChanges();
        unset($changes['updated_at']);
        if (filled($changes)) {
            $admins = User::role(['admin', 'hr_manager'])->active()->get();
            \Illuminate\Support\Facades\Notification::send($admins, new EmployeeProfileUpdated($employee, $changes));
        }

        Notification::make()->success()->title('Profile updated.')->send();
    }
}

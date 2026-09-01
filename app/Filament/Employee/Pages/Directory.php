<?php

namespace App\Filament\Employee\Pages;

use App\Models\Department;
use App\Models\Employee;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;

class Directory extends Page
{
    protected string $view = 'filament.employee.pages.directory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $title = 'Directory';

    /**
     * Active (non-terminated) employees for the directory.
     */
    public function getEmployeesProperty(): Collection
    {
        return Employee::query()
            ->active()
            ->with(['manager', 'department', 'position'])
            ->orderBy(Department::select('name')->whereColumn('departments.id', 'employees.department_id'))
            ->orderBy('full_name')
            ->get();
    }
}

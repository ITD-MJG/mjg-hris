<?php

namespace App\Filament\Employee\Pages;

use App\Models\Employee;
use BackedEnum;
use Filament\Pages\Page;

class Directory extends Page
{
    protected string $view = 'filament.employee.pages.directory';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $title = 'Directory';

    /**
     * Active (non-terminated) employees for the directory.
     */
    public function getEmployeesProperty(): \Illuminate\Database\Eloquent\Collection
    {
        return Employee::query()
            ->active()
            ->with('manager')
            ->orderBy('department')
            ->orderBy('full_name')
            ->get();
    }
}

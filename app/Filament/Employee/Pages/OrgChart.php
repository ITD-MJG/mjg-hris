<?php

namespace App\Filament\Employee\Pages;

use App\Models\Employee;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class OrgChart extends Page
{
    protected string $view = 'filament.employee.pages.org-chart';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $title = 'Org Chart';

    /**
     * Root employees (no manager) with their reports, recursively limited
     * to active employees for the org chart (R2, R4).
     */
    public function getRootsProperty(): Collection
    {
        return Employee::query()
            ->active()
            ->whereNull('manager_id')
            ->with(['reports' => function ($q) {
                $q->active()->with('reports');
            }])
            ->orderBy('full_name')
            ->get();
    }
}

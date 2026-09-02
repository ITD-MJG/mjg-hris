<?php

namespace App\Services;

use App\Imports\DepartmentsImport;
use App\Imports\PositionsImport;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Two-phase import for name-keyed reference data (Departments and Positions).
 *
 * Departments are imported by `name` alone. Positions additionally require a
 * `department` column (the department they belong to) and are unique only
 * within that department, so the same position name may exist across
 * different departments.
 */
class ReferenceImportService
{
    /**
     * Parse an uploaded file into normalized rows and build a review summary.
     *
     * Returns an array with:
     *  - rows:       valid rows to import (duplicates excluded)
     *  - duplicates: count of rows excluded as duplicates
     *  - errors:     human-readable failures that should abort the import
     */
    public function preview(string $modelClass, string $entityType, string $path): array
    {
        $sheet = Excel::toArray($this->importClass($entityType), $path);
        $sheet = $sheet[0] ?? [];

        if (empty($sheet)) {
            return ['rows' => collect(), 'duplicates' => 0, 'errors' => ['The file is empty or has no data rows.']];
        }

        $header = array_map('strtolower', $sheet[0] ?? []);

        // The file must declare a name column.
        if (! in_array('name', $header, true)) {
            return ['rows' => collect(), 'duplicates' => 0, 'errors' => ['The file is missing a required name (name) column.']];
        }

        // Positions must also declare a department column.
        if ($entityType === 'Position' && ! in_array('department', $header, true)) {
            return ['rows' => collect(), 'duplicates' => 0, 'errors' => ['The file is missing a required department column.']];
        }

        $nameIndex = array_search('name', $header, true);
        $deptIndex = $entityType === 'Position' ? array_search('department', $header, true) : null;

        $dataRows = collect(array_slice($sheet, 1))
            ->filter(fn ($row) => filled($row[$nameIndex] ?? null))
            ->values();

        // For positions, group by department so name uniqueness is scoped.
        $existingNames = $modelClass::query()
            ->when(
                $entityType === 'Position',
                fn ($q) => $q->selectRaw('lower(name) as name, department_id'),
            );

        if ($entityType === 'Position') {
            $existing = $existingNames
                ->get()
                ->map(fn ($p) => $p->department_id.'|'.strtolower(trim((string) $p->name)))
                ->flip();
        } else {
            $existing = $modelClass::query()
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->flip();
        }

        $seen = [];
        $duplicates = 0;
        $rows = collect();
        $errors = collect();

        foreach ($dataRows as $row) {
            $name = trim((string) ($row[$nameIndex] ?? ''));
            if ($name === '') {
                continue;
            }

            $data = ['name' => $name];

            if ($entityType === 'Position') {
                $departmentName = trim((string) ($row[$deptIndex] ?? ''));

                if ($departmentName === '') {
                    $errors->push("Row '{$name}' is missing a department.");

                    continue;
                }

                $department = app(DepartmentPositionService::class)->resolveDepartment($departmentName);

                if (! $department) {
                    $errors->push("Row '{$name}' could not resolve its department.");

                    continue;
                }

                $data['department_id'] = $department->id;
                $key = $department->id.'|'.strtolower($name);
            } else {
                $key = strtolower($name);
            }

            if (isset($seen[$key]) || $existing->has($key)) {
                $duplicates++;

                continue;
            }

            $seen[$key] = true;
            $rows->push($data);
        }

        return [
            'rows' => $rows,
            'duplicates' => $duplicates,
            'errors' => $errors->values()->all(),
        ];
    }

    /**
     * Commit valid rows atomically and audit each created record.
     */
    public function commit(string $modelClass, string $entityType, Collection $rows): int
    {
        $created = 0;

        DB::transaction(function () use ($modelClass, $entityType, $rows, &$created) {
            foreach ($rows as $row) {
                $record = $modelClass::create($row);
                app(AuditService::class)->log('created', $entityType, $record->id, null, $row);
                $created++;
            }
        });

        return $created;
    }

    /**
     * Return the marker import class for Excel::toArray() reads.
     */
    protected function importClass(string $entityType): object
    {
        return match ($entityType) {
            'Department' => new DepartmentsImport,
            'Position' => new PositionsImport,
            default => throw new \InvalidArgumentException("Unsupported reference entity: {$entityType}"),
        };
    }
}

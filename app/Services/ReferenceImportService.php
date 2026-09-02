<?php

namespace App\Services;

use App\Imports\DepartmentsImport;
use App\Imports\PositionsImport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Two-phase import for reference data that is keyed by a single unique
 * `name` column (Departments and Positions). A raw sheet is parsed into
 * normalized rows, duplicates are excluded, and valid rows are committed
 * atomically (R15, R16).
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
            return ['rows' => collect(), 'duplicates' => 0, 'errors' => ['The file is missing a required name column.']];
        }

        $nameIndex = array_search('name', $header, true);

        $dataRows = collect(array_slice($sheet, 1))
            ->filter(fn ($row) => filled($row[$nameIndex] ?? null))
            ->values();

        // Normalize names and flag duplicates against existing records.
        $existing = $modelClass::query()
            ->pluck('name')
            ->map(fn ($name) => strtolower(trim((string) $name)))
            ->flip();

        $seen = [];
        $duplicates = 0;
        $rows = collect();

        foreach ($dataRows as $row) {
            $name = trim((string) ($row[$nameIndex] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key]) || $existing->has($key)) {
                $duplicates++;

                continue;
            }

            $seen[$key] = true;
            $rows->push(['name' => $name]);
        }

        return [
            'rows' => $rows,
            'duplicates' => $duplicates,
            'errors' => [],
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

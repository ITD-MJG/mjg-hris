<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Collection;

class ImportPreviewService
{
    /**
     * Parse an uploaded Excel/CSV file into normalized rows and build a
     * review summary for the two-phase import (R15, R16).
     *
     * Returns an array with:
     *  - rows:        valid rows to import (duplicates excluded)
     *  - duplicates:  rows flagged as probable duplicates of existing employees
     *  - unmappable:  rows with cells that failed to map
     */
    public function preview(string $path): array
    {
        $rows = \Maatwebsite\Excel\Facades\Excel::toArray(new \App\Imports\EmployeesImport, $path);
        $sheet = $rows[0] ?? [];

        if (empty($sheet)) {
            return ['rows' => collect(), 'duplicates' => collect(), 'unmappable' => collect(), 'errors' => ['File is empty or has no data rows.']];
        }

        $header = array_map('strtolower', $sheet[0] ?? []);
        $dataRows = collect(array_slice($sheet, 1))
            ->filter(fn ($r) => filled($r[0] ?? null))
            ->values();

        $parsed = $dataRows->map(function ($row) use ($header) {
            return $this->normalRow($header, $row);
        });

        $unmappable = $parsed->filter(fn ($r) => $r['has_errors']);
        $candidates = $parsed->filter(fn ($r) => ! $r['has_errors']);

        $duplicates = collect();
        $rows = collect();
        $seen = [];

        foreach ($candidates as $candidate) {
            // Track within-file duplicates (same email/name in the import).
            $sig = strtolower(trim($candidate['email'] ?: ''))
                .'|'.strtolower(preg_replace('/\s+/', '', $candidate['full_name']));

            if (isset($seen[$sig]) || $this->isDuplicate($candidate)) {
                $duplicates->push($candidate);
            } else {
                $seen[$sig] = true;
                $rows->push($candidate);
            }
        }

        return [
            'rows' => $rows,
            'duplicates' => $duplicates,
            'unmappable' => $unmappable,
            'errors' => $rows->isEmpty() && $duplicates->isEmpty() ? ['No importable rows were found in the file.'] : [],
            'total' => $parsed->count(),
        ];
    }

    /**
     * Normalize a raw sheet row into importable data.
     */
    protected function normalRow(array $header, array $row): array
    {
        $data = [];
        foreach ($header as $index => $column) {
            $data[$column] = $row[$index] ?? null;
        }

        $errors = [];

        $email = is_string($data['email'] ?? null) ? trim($data['email']) : null;
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email '{$email}'";
        }

        $status = $data['employment_status'] ?? 'active';
        if (! in_array($status, ['active', 'on-leave', 'terminated'], true)) {
            $errors[] = "Unknown employment status '{$status}'";
        }

        return [
            'full_name' => trim($data['full_name'] ?? ''),
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'department' => $data['department'] ?? null,
            'position' => $data['position'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'employment_status' => $status,
            'errors' => $errors,
            'has_errors' => filled($errors),
        ];
    }

    /**
     * Fuzzy-match a candidate row against existing employees to prevent
     * duplicate imports (R16).
     */
    protected function isDuplicate(array $candidate): bool
    {
        $existing = Employee::all();

        if ($candidate['email']) {
            $byEmail = $existing->first(fn ($e) => strtolower((string) $e->email) === strtolower($candidate['email']));
            if ($byEmail) {
                return true;
            }
        }

        $normalized = strtolower(preg_replace('/\s+/', '', $candidate['full_name']));

        return $existing->contains(function ($e) use ($normalized) {
            $eName = strtolower(preg_replace('/\s+/', '', (string) $e->full_name));
            // Exact normalized-name match or high-similarity fuzzy match.
            return $eName === $normalized
                || (function_exists('levenshtein') && levenshtein($eName, $normalized) <= max(1, (int) (strlen($normalized) * 0.1)));
        });
    }
}

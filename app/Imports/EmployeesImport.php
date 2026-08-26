<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\Importable;

/**
 * Marker import for Excel::toArray() reads. Parsing and duplicate
 * detection happen in ImportPreviewService (two-phase flow).
 */
class EmployeesImport implements Import
{
    use Importable;
}

<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\Importable;

/**
 * Marker import for Excel::toArray() reads. Parsing and duplicate
 * detection happen inside the Import action (two-phase flow).
 */
class DepartmentsImport implements Import
{
    use Importable;
}

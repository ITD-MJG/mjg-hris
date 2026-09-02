<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Position;

class DepartmentPositionService
{
    /**
     * Resolve a department by name (case-insensitive), creating it if it
     * does not already exist. Returns null when the name is blank.
     */
    public function resolveDepartment(?string $name): ?Department
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return Department::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? Department::create(['name' => $name]);
    }

    /**
     * Resolve a position by name (case-insensitive) within a department,
     * creating it if it does not already exist. Returns null when the name
     * or department is blank.
     */
    public function resolvePosition(?string $name, Department|int|null $department = null): ?Position
    {
        $name = trim((string) $name);

        if ($name === '' || ! $department) {
            return null;
        }

        $departmentId = $department instanceof Department ? $department->id : $department;

        return Position::query()
            ->where('department_id', $departmentId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? Position::create(['name' => $name, 'department_id' => $departmentId]);
    }
}

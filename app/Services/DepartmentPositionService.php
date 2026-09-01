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
        return $this->resolve(Department::class, $name);
    }

    /**
     * Resolve a position by name (case-insensitive), creating it if it does
     * not already exist. Returns null when the name is blank.
     */
    public function resolvePosition(?string $name): ?Position
    {
        return $this->resolve(Position::class, $name);
    }

    /**
     * Generic case-insensitive resolve-or-create by name.
     */
    protected function resolve(string $model, ?string $name)
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        return $model::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first()
            ?? $model::create(['name' => $name]);
    }
}

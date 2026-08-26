<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    /**
     * Admins and HR/Manager can view any employee record.
     * Employees can view the directory (all employee cards), so viewAny is open.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Viewing a specific employee: admins/HR see all; employees see the
     * directory/org chart (public to logged-in users) per R5.
     */
    public function view(User $user, Employee $employee): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']) || $user->employee?->is($employee);
    }

    /**
     * Only admins and HR/Manager may create employee records.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    /**
     * Updating records is the core of the field-level split.
     * - Admins may update any field.
     * - HR/Manager may update identity/employment fields but NOT account mgmt.
     * - Employees may update only their own self-service subset.
     * The caller passes the intended fields via a separate authorization
     * check; see canUpdateFields() for the field allowlist.
     */
    public function update(User $user, Employee $employee): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']) || $user->employee?->is($employee);
    }

    /**
     * Field-level gate for a proposed update.
     * $fields is the array of keys the actor is trying to change.
     */
    public function canUpdateFields(User $user, Employee $employee, array $fields): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('hr_manager')) {
            // HR may edit identity/employment fields but not the account linkage.
            $forbidden = ['user_id'];

            return empty(array_intersect($forbidden, $fields));
        }

        // Employees: only their own record, only the self-service subset.
        if (! $user->employee?->is($employee)) {
            return false;
        }

        return empty(array_diff($fields, Employee::EMPLOYEE_EDITABLE_FIELDS));
    }

    /**
     * Only admins may delete/archive records. HR/Manager cannot (R22).
     */
    public function delete(User $user, Employee $employee): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Only admins may hard-delete (R2 guarded hard-delete).
     */
    public function forceDelete(User $user, Employee $employee): bool
    {
        return $user->hasRole('admin');
    }
}

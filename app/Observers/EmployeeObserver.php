<?php

namespace App\Observers;

use App\Models\Employee;

class EmployeeObserver
{
    /**
     * Handle archive lifecycle (R2, R23):
     * - Terminating an employee deactivates their login immediately.
     * - Terminating an employee who is a manager forces reassignment of
     *   their reports (they can no longer be a manager).
     * - Reactivating restores their login.
     */
    public function saved(Employee $employee): void
    {
        $wasTerminated = $employee->getOriginal('employment_status') === Employee::STATUS_TERMINATED;
        $nowTerminated = $employee->employment_status === Employee::STATUS_TERMINATED;

        // Deactivate / restore login based on employment status (R23).
        if ($employee->user && $wasTerminated !== $nowTerminated) {
            $employee->user->update(['is_active' => ! $nowTerminated]);
        }

        // A terminated employee can no longer be a manager — orphan their reports
        // to their new manager if provided, otherwise clear the relationship (R2).
        if ($nowTerminated && $employee->reports()->exists()) {
            $employee->reports()->update(['manager_id' => $employee->manager_id]);
        }
    }
}

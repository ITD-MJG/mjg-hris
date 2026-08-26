<?php

namespace App\Observers;

use App\Models\Employee;
use App\Services\AuditService;

class EmployeeObserver
{
    public function __construct(private AuditService $audit)
    {
    }

    /**
     * Handle archive lifecycle (R2, R23):
     * - Terminating an employee deactivates their login immediately.
     * - Terminating an employee who is a manager forces reassignment of
     *   their reports (they can no longer be a manager).
     * - Reactivating restores their login.
     */
    public function saved(Employee $employee): void
    {
        // Archive lifecycle.
        $wasTerminated = $employee->getOriginal('employment_status') === Employee::STATUS_TERMINATED;
        $nowTerminated = $employee->employment_status === Employee::STATUS_TERMINATED;

        if ($employee->user && $wasTerminated !== $nowTerminated) {
            $employee->user->update(['is_active' => ! $nowTerminated]);
        }

        if ($nowTerminated && $employee->reports()->exists()) {
            $employee->reports()->update(['manager_id' => $employee->manager_id]);
        }

        // Audit every saved change (R12, R18).
        $this->auditEmployeeChange($employee);
    }

    /**
     * Audit a saved employee change (R12) and feed the employment-history
     * timeline (R18).
     */
    protected function auditEmployeeChange(Employee $employee): void
    {
        if (! $employee->wasChanged()) {
            return;
        }

        $changes = $employee->getChanges();
        unset($changes['updated_at']);

        if (empty($changes)) {
            return;
        }

        $before = [];
        $after = [];
        foreach ($changes as $key => $value) {
            $before[$key] = $employee->getOriginal($key);
            $after[$key] = $value;
        }

        $this->audit->log('updated', 'Employee', $employee->id, $before, $after);
    }
}

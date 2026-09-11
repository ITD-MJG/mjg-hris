<?php

namespace App\Services;

use App\Models\ContractDraft;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Promotes a contract draft's candidate into a real employee record.
 *
 * The draft exists precisely because the person was not in the HRIS when the
 * contract was drafted; this closes that gap by creating the employee from the
 * contract's own party details and linking the two together.
 */
class ContractOnboardingService
{
    public function onboard(ContractDraft $draft): Employee
    {
        if ($draft->employee_id !== null) {
            throw new RuntimeException('This contract draft has already been onboarded.');
        }

        if ($draft->status !== ContractDraft::STATUS_GENERATED) {
            throw new RuntimeException('Generate the PKWT before onboarding this candidate.');
        }

        return DB::transaction(function () use ($draft) {
            $employee = Employee::create([
                'full_name' => $draft->full_name,
                'department_id' => $this->resolveDepartment($draft)->id,
                'position_id' => $this->resolvePosition($draft)->id,
                'hire_date' => $draft->start_date,
                'employment_status' => Employee::STATUS_ACTIVE,
            ]);

            // The generated PKWT belongs to the employee from now on, which is
            // what puts it in their document list and behind their own access.
            $draft->document?->update(['employee_id' => $employee->id]);

            $draft->forceFill([
                'employee_id' => $employee->id,
                'status' => ContractDraft::STATUS_ONBOARDED,
            ])->save();

            return $employee;
        });
    }

    /**
     * Match the contract's department name to an existing row, or create it.
     */
    private function resolveDepartment(ContractDraft $draft): Department
    {
        return Department::firstOrCreate(['name' => $draft->department_name]);
    }

    /**
     * Match the position within its department, or create it there.
     */
    private function resolvePosition(ContractDraft $draft): Position
    {
        return Position::firstOrCreate([
            'name' => $draft->position_name,
            'department_id' => $this->resolveDepartment($draft)->id,
        ]);
    }
}

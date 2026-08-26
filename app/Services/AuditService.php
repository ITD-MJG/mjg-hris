<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class AuditService
{
    /**
     * Record a change to the append-only audit log (R12).
     * Also serves the employment-history timeline (R18) for role/status/
     * department changes on an employee.
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /**
     * Log a model update, capturing only the changed attributes.
     */
    public function logModelUpdate(Model $model, array $changes): AuditLog
    {
        $before = [];
        $after = [];

        foreach ($changes as $key => $value) {
            $before[$key] = $model->getOriginal($key);
            $after[$key] = $value;
        }

        return $this->log('updated', class_basename($model), $model->id, $before, $after);
    }

    /**
     * Employment-history entries for an employee profile (R18):
     * audit records where role/status/department changed.
     */
    public function employmentTimeline(int $employeeId): Collection
    {
        $relevant = ['position', 'department', 'employment_status', 'manager_id'];

        return AuditLog::query()
            ->where('entity_type', 'Employee')
            ->where('entity_id', $employeeId)
            ->whereNotNull('after')
            ->with('user')
            ->orderByDesc('created_at')
            ->get()
            ->filter(function (AuditLog $log) use ($relevant) {
                return filled(array_intersect(array_keys($log->after ?? []), $relevant));
            })
            ->values();
    }
}

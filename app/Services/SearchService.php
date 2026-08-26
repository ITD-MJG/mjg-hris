<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Employee;
use App\Models\User;

class SearchService
{
    /**
     * Search employees by name/role/department and documents by metadata
     * (title/type/tags/employee), honoring document access rules (R6, R7).
     *
     * Returns a structured collection with 'employees' and 'documents' keys.
     */
    public function search(?User $user, string $term): array
    {
        $term = trim($term);

        if ($term === '') {
            return ['employees' => collect(), 'documents' => collect()];
        }

        $employees = Employee::query()
            ->active()
            ->where(function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                    ->orWhere('position', 'like', "%{$term}%")
                    ->orWhere('department', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->with('manager')
            ->orderBy('full_name')
            ->limit(25)
            ->get();

        $documents = $this->accessibleDocuments($user, $term)
            ->with('employee')
            ->limit(25)
            ->get();

        return [
            'employees' => $employees,
            'documents' => $documents,
        ];
    }

    /**
     * Document query restricted to what the user may view (R7):
     * admins/HR see all; employees see only their own documents.
     */
    protected function accessibleDocuments(?User $user, string $term)
    {
        $query = Document::query()
            ->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('type', 'like', "%{$term}%")
                    ->orWhereJsonContains('tags', $term)
                    ->orWhereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$term}%"));
            });

        // Employees (non-admin/hr) only see documents they own (R8).
        if (! $user?->hasAnyRole(['admin', 'hr_manager'])) {
            $query->whereHas('employee', function ($q) use ($user) {
                $q->where('user_id', $user?->id);
            });
        }

        return $query;
    }
}

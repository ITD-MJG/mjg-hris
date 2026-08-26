<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Admins and HR/Manager see all documents; employees see only their own.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Viewing/downloading a document: admins/HR see all; employees see only
     * documents belonging to their own employee record (R8).
     */
    public function view(User $user, Document $document): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']) || $this->isOwner($user, $document);
    }

    /**
     * Only admins and HR/Manager upload documents (R3, R8).
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    public function update(User $user, Document $document): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    /**
     * Only admins may delete documents; HR/Manager cannot (R22 spirit).
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Whether the given user is the owner (employee) of the document.
     */
    public function isOwner(User $user, Document $document): bool
    {
        return $user->employee?->is($document->employee) ?? false;
    }
}

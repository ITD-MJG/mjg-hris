<?php

namespace App\Policies;

use App\Models\ContractDraft;
use App\Models\User;

class ContractDraftPolicy
{
    /**
     * Admins and HR/Manager see the contract pipeline.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    public function view(User $user, ContractDraft $draft): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    /**
     * Drafting a PKWT for a candidate is an HR action.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    public function update(User $user, ContractDraft $draft): bool
    {
        return $user->hasAnyRole(['admin', 'hr_manager']);
    }

    /**
     * Once a contract has been generated the terms are the basis of an issued
     * document, so only admins may remove it.
     */
    public function delete(User $user, ContractDraft $draft): bool
    {
        return $user->hasRole('admin');
    }
}

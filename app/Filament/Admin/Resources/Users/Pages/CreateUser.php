<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * The form no longer exposes a password field, so new accounts are
     * provisioned with the standard HRIS default. The model's `hashed`
     * cast takes care of hashing the plain value.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = User::DEFAULT_PASSWORD;

        return $data;
    }

    /**
     * Role assignment via the relationship select mutates the roles pivot;
     * flush Spatie's permission cache so role-gated access reflects the
     * change immediately (avoids up-to-24h staleness for new promotions).
     */
    protected function afterCreate(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

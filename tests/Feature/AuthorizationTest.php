<?php

use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Policies\EmployeePolicy;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

function makeRoleUser(string $role): User
{
    $role = Role::findOrCreate($role);
    $user = User::factory()->create();
    $user->assignRole($role);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('admin can view and edit any employee', function () {
    $admin = makeRoleUser('admin');
    $employee = Employee::factory()->create();

    expect($admin->can('view', $employee))->toBeTrue()
        ->and($admin->can('update', $employee))->toBeTrue()
        ->and($admin->can('delete', $employee))->toBeTrue();
});

it('admin can update any fields including identity', function () {
    $admin = makeRoleUser('admin');
    $employee = Employee::factory()->create();

    expect($admin->can('update', $employee))->toBeTrue()
        ->and((new EmployeePolicy)->canUpdateFields($admin, $employee, ['full_name', 'position', 'hire_date']))->toBeTrue();
});

it('hr_manager can edit records but not delete or manage accounts', function () {
    $hr = makeRoleUser('hr_manager');
    $employee = Employee::factory()->create();

    expect($hr->can('update', $employee))->toBeTrue()
        ->and($hr->can('delete', $employee))->toBeFalse();
});

it('hr_manager cannot manage user accounts', function () {
    $hr = makeRoleUser('hr_manager');
    $target = User::factory()->create();

    expect($hr->can('create', User::class))->toBeFalse()
        ->and($hr->can('update', $target))->toBeFalse();
});

it('employee can only update their own self-service fields', function () {
    $employee = Employee::factory()->create();
    $user = makeRoleUser('employee');
    $employee->update(['user_id' => $user->id]);
    $other = Employee::factory()->create();

    $policy = new EmployeePolicy;

    // Own record, allowed fields.
    expect($policy->canUpdateFields($user, $employee, ['phone', 'email', 'emergency_contact']))->toBeTrue();

    // Own record, forbidden identity fields.
    expect($policy->canUpdateFields($user, $employee, ['position', 'hire_date', 'full_name']))->toBeFalse();

    // Someone else's record — denied entirely.
    expect($user->can('update', $other))->toBeFalse();
});

it('employee cannot delete any record', function () {
    $user = makeRoleUser('employee');
    $employee = Employee::factory()->create();

    expect($user->can('delete', $employee))->toBeFalse();
});

it('admins and hr can view any document, employees only their own', function () {
    $admin = makeRoleUser('admin');
    $hr = makeRoleUser('hr_manager');
    $ownerEmployee = Employee::factory()->create();
    $ownerUser = makeRoleUser('employee');
    $ownerEmployee->update(['user_id' => $ownerUser->id]);
    $otherEmployee = Employee::factory()->create();

    $ownDoc = Document::factory()->create(['employee_id' => $ownerEmployee->id]);
    $otherDoc = Document::factory()->create(['employee_id' => $otherEmployee->id]);

    expect($admin->can('view', $otherDoc))->toBeTrue()
        ->and($hr->can('view', $otherDoc))->toBeTrue()
        ->and($ownerUser->can('view', $ownDoc))->toBeTrue()
        ->and($ownerUser->can('view', $otherDoc))->toBeFalse();
});

it('only admins and hr can upload documents', function () {
    $admin = makeRoleUser('admin');
    $hr = makeRoleUser('hr_manager');
    $user = makeRoleUser('employee');

    expect($admin->can('create', Document::class))->toBeTrue()
        ->and($hr->can('create', Document::class))->toBeTrue()
        ->and($user->can('create', Document::class))->toBeFalse();
});

it('only admins can delete documents', function () {
    $admin = makeRoleUser('admin');
    $hr = makeRoleUser('hr_manager');
    $doc = Document::factory()->create();

    expect($admin->can('delete', $doc))->toBeTrue()
        ->and($hr->can('delete', $doc))->toBeFalse();
});

it('deactivated users cannot access any panel', function () {
    $role = Role::findOrCreate('admin');
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole($role);

    $panel = Filament\Facades\Filament::getPanel('admin');

    expect($user->canAccessPanel($panel))->toBeFalse();
});

it('employees cannot access the admin panel but admin can', function () {
    $employeeUser = makeRoleUser('employee');
    $admin = makeRoleUser('admin');

    $adminPanel = Filament\Facades\Filament::getPanel('admin');

    expect($employeeUser->canAccessPanel($adminPanel))->toBeFalse()
        ->and($admin->canAccessPanel($adminPanel))->toBeTrue();
});

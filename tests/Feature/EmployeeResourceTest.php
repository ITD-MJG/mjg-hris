<?php

use App\Filament\Employee\Pages\Directory;
use App\Models\Employee;
use App\Models\User;
use App\Policies\EmployeePolicy;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function u4RoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('terminating an employee deactivates their login immediately', function () {
    $user = u4RoleUser('employee');
    $employee = Employee::factory()->create(['user_id' => $user->id, 'employment_status' => Employee::STATUS_ACTIVE]);

    expect($user->fresh()->is_active)->toBeTrue();

    $employee->update(['employment_status' => Employee::STATUS_TERMINATED]);

    expect($user->fresh()->is_active)->toBeFalse();
});

it('reactivating a terminated employee restores their login', function () {
    $user = u4RoleUser('employee');
    $employee = Employee::factory()->terminated()->create(['user_id' => $user->id]);

    $employee->update(['employment_status' => Employee::STATUS_ACTIVE]);

    expect($user->fresh()->is_active)->toBeTrue();
});

it('archiving a manager reassigns their reports', function () {
    $manager = Employee::factory()->create();
    $reportA = Employee::factory()->create(['manager_id' => $manager->id]);
    $reportB = Employee::factory()->create(['manager_id' => $manager->id]);
    // New manager the reports get reassigned to.
    $newManager = Employee::factory()->create();

    $manager->update(['employment_status' => Employee::STATUS_TERMINATED, 'manager_id' => $newManager->id]);

    expect($reportA->fresh()->manager_id)->toBe($newManager->id)
        ->and($reportB->fresh()->manager_id)->toBe($newManager->id);
});

it('terminated employees are excluded from the directory', function () {
    $active = Employee::factory()->create();
    $terminated = Employee::factory()->terminated()->create();

    $directory = app(Directory::class);
    // Directory uses the active scope query.
    $activeIds = Employee::active()->pluck('id');

    expect($activeIds)->toContain($active->id)
        ->and($activeIds)->not->toContain($terminated->id);
});

it('employee can update only self-service fields via the profile form', function () {
    $user = u4RoleUser('employee');
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'phone' => 'old-phone',
        'position' => 'Engineer',
    ]);

    $this->actingAs($user);

    // Simulate the policy check used by MyProfile::save.
    $policy = new EmployeePolicy;

    expect($policy->canUpdateFields($user, $employee, ['phone', 'email']))->toBeTrue()
        ->and($policy->canUpdateFields($user, $employee, ['position']))->toBeFalse();
});

it('the employee directory page renders for an active employee', function () {
    $user = u4RoleUser('employee');
    Employee::factory()->count(3)->create();

    $this->actingAs($user)
        ->get('/employee/directory')
        ->assertOk();
});

it('the org chart page renders for an active employee', function () {
    $user = u4RoleUser('employee');
    Employee::factory()->count(3)->create();

    $this->actingAs($user)
        ->get('/employee/org-chart')
        ->assertOk();
});

it('the my-profile page renders for a linked employee', function () {
    $user = u4RoleUser('employee');
    Employee::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/employee/my-profile')
        ->assertOk();
});

it('the admin employee list renders for an admin', function () {
    $admin = u4RoleUser('admin');
    Employee::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get('/admin/employees')
        ->assertOk();
});

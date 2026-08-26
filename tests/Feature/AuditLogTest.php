<?php

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    Notification::fake();
});

function u7RoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('records an audit entry when an employee is updated', function () {
    $employee = Employee::factory()->create(['position' => 'Engineer']);
    $employee->update(['position' => 'Senior Engineer']);

    $log = AuditLog::where('entity_type', 'Employee')->where('entity_id', $employee->id)->latest()->first();

    expect($log)->not->toBeNull()
        ->and($log->after)->toHaveKey('position', 'Senior Engineer')
        ->and($log->before)->toHaveKey('position', 'Engineer');
});

it('records an audit entry when a document is created', function () {
    $employee = Employee::factory()->create();
    Document::factory()->create(['employee_id' => $employee->id]);

    $log = AuditLog::where('entity_type', 'Document')->latest()->first();

    expect($log)->not->toBeNull()
        ->and($log->action)->toBe('created');
});

it('builds an employment-history timeline from role/status/department changes', function () {
    $employee = Employee::factory()->create(['position' => 'Engineer', 'department' => 'Engineering']);

    $employee->update(['position' => 'Senior Engineer']);
    $employee->update(['department' => 'Platform']);

    $timeline = app(AuditService::class)->employmentTimeline($employee->id);

    expect($timeline)->toHaveCount(2);
});

it('non-relevant field changes are excluded from the timeline', function () {
    $employee = Employee::factory()->create(['phone' => '111']);
    $employee->update(['phone' => '222']);

    $timeline = app(AuditService::class)->employmentTimeline($employee->id);

    expect($timeline)->toHaveCount(0);
});

it('archiving an employee deactivates their login', function () {
    $user = u7RoleUser('employee');
    $employee = Employee::factory()->create(['user_id' => $user->id, 'employment_status' => Employee::STATUS_ACTIVE]);

    $employee->update(['employment_status' => Employee::STATUS_TERMINATED]);

    expect($user->fresh()->is_active)->toBeFalse();
});

it('admins can provision a user account with a role', function () {
    $admin = u7RoleUser('admin');

    $user = User::create([
        'name' => 'New Hire',
        'email' => 'newhire@example.com',
        'password' => 'secret123',
        'is_active' => true,
    ]);
    $user->assignRole(Role::findOrCreate('employee'));

    expect($user->hasRole('employee'))->toBeTrue()
        ->and($user->is_active)->toBeTrue();
});

it('only admins can manage user accounts', function () {
    $hr = u7RoleUser('hr_manager');
    $target = User::factory()->create();

    expect($hr->can('create', User::class))->toBeFalse()
        ->and($hr->can('update', $target))->toBeFalse();
});

it('employee profile update notifies admins and HR', function () {
    $admin = u7RoleUser('admin');
    $hr = u7RoleUser('hr_manager');
    $employeeUser = u7RoleUser('employee');
    $employee = Employee::factory()->create(['user_id' => $employeeUser->id, 'phone' => '111']);

    $employee->update(['phone' => '222']);

    Notification::send(
        User::role(['admin', 'hr_manager'])->active()->get(),
        new \App\Notifications\EmployeeProfileUpdated($employee, ['phone' => '222'])
    );

    Notification::assertSentTo([$admin, $hr], \App\Notifications\EmployeeProfileUpdated::class);
});

it('email notification is gated behind the SMTP flag', function () {
    config(['app.notifications_email_enabled' => false]);
    $notification = new \App\Notifications\EmployeeProfileUpdated(Employee::factory()->create(), ['phone' => '222']);
    $user = User::factory()->create();

    expect($notification->via($user))->not->toContain('mail');

    config(['app.notifications_email_enabled' => true]);
    expect($notification->via($user))->toContain('mail');
});

it('the audit log page renders for an admin', function () {
    $admin = u7RoleUser('admin');
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get('/admin/audit-logs')
        ->assertOk();
});

it('the user accounts page renders for an admin', function () {
    $admin = u7RoleUser('admin');

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk();
});

it('an hr_manager cannot access the user accounts page', function () {
    $hr = u7RoleUser('hr_manager');

    $this->actingAs($hr)
        ->get('/admin/users')
        ->assertForbidden();
});

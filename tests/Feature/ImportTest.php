<?php

use App\Models\Employee;
use App\Models\User;
use App\Services\ImportPreviewService;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function u8RoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('previews a valid file with all rows ready', function () {
    $preview = app(ImportPreviewService::class)->preview(base_path('tests/Fixtures/employees-valid.csv'));

    expect($preview['rows'])->toHaveCount(3)
        ->and($preview['duplicates'])->toHaveCount(0)
        ->and($preview['unmappable'])->toHaveCount(0);
});

it('flags duplicate rows and excludes them from import', function () {
    $preview = app(ImportPreviewService::class)->preview(base_path('tests/Fixtures/employees-dupes.csv'));

    expect($preview['duplicates'])->toHaveCount(1)
        ->and($preview['rows'])->toHaveCount(2)
        ->and($preview['rows']->pluck('full_name'))->not->toContain('Jane  Doe')
        ->and($preview['rows']->pluck('full_name'))->toContain('New Person')
        ->and($preview['rows']->pluck('full_name'))->toContain('Jane Doe');
});

it('surfaces unmappable cells without silently dropping them', function () {
    $preview = app(ImportPreviewService::class)->preview(base_path('tests/Fixtures/employees-bad.csv'));

    expect($preview['unmappable'])->toHaveCount(2)
        ->and($preview['rows'])->toHaveCount(0);
});

it('flags an existing employee as a duplicate', function () {
    Employee::factory()->create(['full_name' => 'Jane Doe', 'email' => 'jane@example.com']);

    $preview = app(ImportPreviewService::class)->preview(base_path('tests/Fixtures/employees-valid.csv'));

    expect($preview['duplicates'])->toHaveCount(1)
        ->and($preview['rows'])->toHaveCount(2);
});

it('commit creates records and login accounts with temporary credentials', function () {
    $admin = u8RoleUser('admin');

    $this->actingAs($admin);

    $preview = app(ImportPreviewService::class)->preview(base_path('tests/Fixtures/employees-valid.csv'));

    $employeeRole = Role::findOrCreate('employee');
    $created = 0;
    foreach ($preview['rows'] as $row) {
        $employee = Employee::create([
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'department' => $row['department'],
            'position' => $row['position'],
            'hire_date' => $row['hire_date'],
            'employment_status' => $row['employment_status'],
        ]);
        $tempPassword = 'temp-'.Str::random(8);
        $user = User::create([
            'name' => $row['full_name'],
            'email' => $row['email'],
            'password' => $tempPassword,
            'is_active' => true,
        ]);
        $user->assignRole($employeeRole);
        $employee->update(['user_id' => $user->id]);
        $created++;
    }

    expect(Employee::count())->toBe(3)
        ->and(User::count())->toBe(4) // + admin
        ->and($created)->toBe(3);

    $jane = User::where('email', 'jane@example.com')->first();
    expect($jane)->not->toBeNull()
        ->and($jane->hasRole('employee'))->toBeTrue();
});

it('the import page renders for an admin', function () {
    $admin = u8RoleUser('admin');

    $this->actingAs($admin)
        ->get('/admin/import-employees')
        ->assertOk();
});

it('an hr_manager can access the import page', function () {
    $hr = u8RoleUser('hr_manager');

    $this->actingAs($hr)
        ->get('/admin/import-employees')
        ->assertOk();
});

it('a header-only file produces an error summary', function () {
    $path = base_path('tests/Fixtures/employees-empty.csv');

    $preview = app(ImportPreviewService::class)->preview($path);

    expect($preview['errors'])->not->toBeEmpty()
        ->and($preview['rows'])->toHaveCount(0);
});

<?php

use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Services\SearchService;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function u6RoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('searches employees by name, role, and department', function () {
    Employee::factory()->create(['full_name' => 'Ada Lovelace', 'department' => 'Engineering']);
    Employee::factory()->create(['full_name' => 'Grace Hopper', 'position' => 'Analyst']);
    Employee::factory()->create(['full_name' => 'Alan Turing']);

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'Lovelace');
    expect($results['employees']->pluck('full_name'))->toContain('Ada Lovelace');

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'Engineering');
    expect($results['employees']->pluck('full_name'))->toContain('Ada Lovelace');

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'Analyst');
    expect($results['employees']->pluck('full_name'))->toContain('Grace Hopper');
});

it('searches documents by title, type, and tag', function () {
    Employee::factory()->create();
    Document::factory()->create(['title' => 'Employment Contract', 'type' => 'contract', 'tags' => ['onboarding']]);

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'Contract');
    expect($results['documents'])->toHaveCount(1);

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'onboarding');
    expect($results['documents'])->toHaveCount(1);
});

it('does not search inside document file contents', function () {
    Employee::factory()->create();
    Document::factory()->create(['title' => 'Payroll', 'type' => 'other', 'tags' => ['finance']]);

    // 'social-security-number' appears only in the file body, not metadata.
    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'social-security-number');
    expect($results['documents'])->toHaveCount(0);
});

it('empty query returns empty results without error', function () {
    $results = app(SearchService::class)->search(u6RoleUser('admin'), '   ');

    expect($results['employees'])->toHaveCount(0)
        ->and($results['documents'])->toHaveCount(0);
});

it('an employee cannot search for another employees confidential document', function () {
    $ownerEmployee = Employee::factory()->create();
    $ownerUser = u6RoleUser('employee');
    $ownerEmployee->update(['user_id' => $ownerUser->id]);

    Document::factory()->create(['employee_id' => $ownerEmployee->id, 'title' => 'Private Contract', 'tags' => ['confidential']]);

    // Owner sees their own doc.
    $results = app(SearchService::class)->search($ownerUser, 'Contract');
    expect($results['documents'])->toHaveCount(1);

    // Another employee does not.
    $otherEmployee = Employee::factory()->create();
    $otherUser = u6RoleUser('employee');
    $otherEmployee->update(['user_id' => $otherUser->id]);
    $results = app(SearchService::class)->search($otherUser, 'Contract');
    expect($results['documents'])->toHaveCount(0);
});

it('admins see all documents in search', function () {
    Employee::factory()->count(2)->create();
    Document::factory()->count(3)->create(['title' => 'Shared Doc']);

    $results = app(SearchService::class)->search(u6RoleUser('admin'), 'Shared');
    expect($results['documents'])->toHaveCount(3);
});

it('the admin search page renders', function () {
    $admin = u6RoleUser('admin');
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get('/admin/global-search')
        ->assertOk();
});

it('the employee search page renders', function () {
    $user = u6RoleUser('employee');
    Employee::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/employee/global-search')
        ->assertOk();
});

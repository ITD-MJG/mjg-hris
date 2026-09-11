<?php

use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function userResourceRoleUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('lets a super admin open the user accounts list', function () {
    $this->actingAs(userResourceRoleUser('super_admin'))
        ->get('/admin/users')
        ->assertOk();
});

it('lets a super admin open the create user page', function () {
    $this->actingAs(userResourceRoleUser('super_admin'))
        ->get('/admin/users/create')
        ->assertOk();
});

it('lets a super admin edit another account', function () {
    $target = User::factory()->create();

    $this->actingAs(userResourceRoleUser('super_admin'))
        ->get("/admin/users/{$target->id}/edit")
        ->assertOk();
});

it('lets an admin open the user accounts list', function () {
    $this->actingAs(userResourceRoleUser('admin'))
        ->get('/admin/users')
        ->assertOk();
});

it('forbids an hr manager from opening the user accounts list', function () {
    $this->actingAs(userResourceRoleUser('hr_manager'))
        ->get('/admin/users')
        ->assertForbidden();
});

it('forbids an employee from opening the user accounts list', function () {
    $this->actingAs(userResourceRoleUser('employee'))
        ->get('/admin/users')
        ->assertForbidden();
});

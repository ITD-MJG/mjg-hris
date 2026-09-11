<?php

use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

use function Pest\Laravel\assertDatabaseHas;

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

it('does not offer a password field on the user form', function () {
    $this->actingAs(userResourceRoleUser('admin'));

    Livewire::test(CreateUser::class)
        ->assertFormFieldDoesNotExist('password');
});

it('provisions a new account with the HRIS default password', function () {
    $this->actingAs(userResourceRoleUser('admin'));

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Siti Rahayu',
            'email' => 'siti@example.com',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(User::class, [
        'name' => 'Siti Rahayu',
        'email' => 'siti@example.com',
    ]);

    $created = User::where('email', 'siti@example.com')->firstOrFail();

    expect(Hash::check(User::DEFAULT_PASSWORD, $created->password))->toBeTrue();
});

it('keeps the existing password when an account is edited', function () {
    $this->actingAs(userResourceRoleUser('admin'));

    $target = User::factory()->create(['password' => 'an-old-password']);
    $originalHash = $target->password;

    Livewire::test(EditUser::class, ['record' => $target->id])
        ->fillForm(['name' => 'Renamed Account'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->name)->toBe('Renamed Account')
        ->and($target->fresh()->password)->toBe($originalHash);
});

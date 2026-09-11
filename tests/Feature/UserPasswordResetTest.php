<?php

use App\Filament\Admin\Resources\Users\Actions\ResetPasswordAction;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function userResetAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

it('resets the account password to the HRIS default', function () {
    $this->actingAs(userResetAdmin());

    $target = User::factory()->create(['password' => 'an-old-password']);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('resetPassword')->table($target));

    expect(Hash::check(ResetPasswordAction::DEFAULT_PASSWORD, $target->fresh()->password))->toBeTrue()
        ->and(Hash::check('an-old-password', $target->fresh()->password))->toBeFalse();
});

it('sends a notification naming the account that was reset', function () {
    $this->actingAs(userResetAdmin());

    $target = User::factory()->create();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('resetPassword')->table($target))
        ->assertNotified('Password reset');
});

it('leaves the rest of the account untouched when resetting', function () {
    $this->actingAs(userResetAdmin());

    $target = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com']);
    $target->assignRole(Role::findOrCreate('employee'));

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('resetPassword')->table($target));

    expect($target->fresh()->name)->toBe('Budi Santoso')
        ->and($target->fresh()->email)->toBe('budi@example.com')
        ->and($target->fresh()->is_active)->toBeTrue()
        ->and($target->fresh()->hasRole('employee'))->toBeTrue();
});

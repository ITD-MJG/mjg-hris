<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

it('boots the application', function () {
    $this->get('/')->assertStatus(200);
});

it('loads the filament admin login page', function () {
    $this->get('/admin/login')->assertStatus(200);
});

it('registers the filament admin routes', function () {
    expect(Route::has('filament.admin.pages.dashboard'))->toBeTrue();
});

it('renders the positions list for an admin', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));

    $this->actingAs($user)
        ->get('/admin/positions')
        ->assertOk();
});

it('renders the departments list for an admin', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));

    $this->actingAs($user)
        ->get('/admin/departments')
        ->assertOk();
});

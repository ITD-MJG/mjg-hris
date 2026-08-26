<?php

use Illuminate\Support\Facades\Route;

it('boots the application', function () {
    $this->get('/')->assertStatus(200);
});

it('loads the filament admin login page', function () {
    $this->get('/admin/login')->assertStatus(200);
});

it('registers the filament admin routes', function () {
    expect(Route::has('filament.admin.pages.dashboard'))->toBeTrue();
});

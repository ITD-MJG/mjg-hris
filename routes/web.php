<?php

use App\Http\Controllers\DocumentDownloadController;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(Filament::getLoginUrl()));

// Policy-gated secure document download (R8, R13).
Route::get('/documents/{version}/download', DocumentDownloadController::class)
    ->middleware('auth')
    ->name('documents.download');

// Fallback named login route used by the 'auth' middleware redirect.
Route::get('/login', fn () => redirect('/admin/login'))->name('login');

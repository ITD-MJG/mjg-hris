<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\Employee;
use App\Observers\DocumentObserver;
use App\Observers\EmployeeObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Employee::observe(EmployeeObserver::class);
        Document::observe(DocumentObserver::class);
    }
}

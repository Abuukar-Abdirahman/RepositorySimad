<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\Faculty;
use App\Observers\DepartmentObserver;
use App\Observers\FacultyObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Faculty::observe(FacultyObserver::class);
        Department::observe(DepartmentObserver::class);
    }
}

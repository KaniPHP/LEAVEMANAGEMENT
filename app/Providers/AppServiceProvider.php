<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Eloquent\EloquentEmployeeRepository;
use App\Repositories\Contracts\LeaveApplicationRepositoryInterface;
use App\Repositories\Eloquent\EloquentLeaveApplicationRepository;
use App\Repositories\Contracts\LeaveTypeRepositoryInterface;
use App\Repositories\Eloquent\EloquentLeaveTypeRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EloquentEmployeeRepository::class);
        $this->app->bind(LeaveApplicationRepositoryInterface::class, EloquentLeaveApplicationRepository::class);
        $this->app->bind(LeaveTypeRepositoryInterface::class, EloquentLeaveTypeRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination::custom');
    }
}

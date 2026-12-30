<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\ESeatBooking\Repositaries\ESeatBookingImplementation;
use Modules\ESeatBooking\Repositaries\ESeatBookingInterface;
use Modules\RouteSchedule\Repositaries\RouteScheduleImplementation;
use Modules\RouteSchedule\Repositaries\RouteScheduleInterface;
use Modules\UserManagement\app\Repositaries\UserImplementation;
use Modules\UserManagement\app\Repositaries\UserInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind User repository interface with implementation
        $this->app->bind(
            UserInterface::class,
            UserImplementation::class
        );

        // Bind Route Schedule repository interface with implementation
        $this->app->bind(
            RouteScheduleInterface::class,
            RouteScheduleImplementation::class
        );

        // Bind E-Seat Booking repository interface with implementation
        $this->app->bind(
            ESeatBookingInterface::class,
            ESeatBookingImplementation::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
    }
}
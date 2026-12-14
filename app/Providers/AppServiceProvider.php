<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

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
        \App\Models\PickupRequest::observe(\App\Observers\PickupNoticeObserver::class);
        \App\Models\Tagihan::observe(\App\Observers\InvoiceNoticeObserver::class);
        Gate::define('access-admin', fn (User $user) => $user->is_admin);
        Gate::define('access-worker', fn (User $user) => $user->isStaff() && $user->collectionStaff->active);
    }
}

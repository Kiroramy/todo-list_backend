<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport; // أضف هذا السطر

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
            Passport::loadKeysFrom(storage_path());
    Passport::enablePasswordGrant();
        // صلاحية Access Token (بالدقائق)
    Passport::tokensExpireIn(now()->addDays(15));
    
        // صلاحية Refresh Token (بالدقائق)
    Passport::refreshTokensExpireIn(now()->addDays(30));
        //
    }
}

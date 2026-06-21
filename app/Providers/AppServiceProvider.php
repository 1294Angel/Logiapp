<?php

namespace App\Providers;

use App\Auth\EncryptedUserProvider;
use App\Models\PickupLocation;
use App\Models\Show;
use App\Observers\PickupLocationObserver;
use App\Observers\ShowObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Auth::provider('encrypted-eloquent', function ($app, array $config) {
            return new EncryptedUserProvider($app['hash'], $config['model']);
        });

        Show::observe(ShowObserver::class);
        PickupLocation::observe(PickupLocationObserver::class);
    }
}

<?php

namespace AbdullahAltun\OneSignal;

use Illuminate\Support\ServiceProvider;

class OneSignalServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        if($this->app->runningInConsole()){
            $this->loadMigrationsFrom(__DIR__ . '/database/Migrations/');

            $this->publishes([
                __DIR__ . '/Config/onesignal.php' => config_path('onesignal.php'),
            ], 'onesignal-config');
        }
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/Config/onesignal.php', 'onesignal'
        );

        $this->app->singleton('onesignal', function ($app) {
            return new OneSignal();
        });
    }

    /**
     * It returns an array of the service names that the service provider registers.
     *
     * @return The service provider class name.
     */
    public function provides()
    {
        return ['onesignal'];
    }
}

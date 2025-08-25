<?php

namespace Asciisd\LaravelZohoCrm;

use Illuminate\Support\ServiceProvider;
use Asciisd\LaravelZohoCrm\Console\Commands\ZohoCrmTokenCommand;
use Asciisd\LaravelZohoCrm\Console\Commands\ZohoCrmTestCommand;

class ZohoCrmServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/zoho-crm.php',
            'zoho-crm'
        );

        $this->app->singleton('zoho-crm', function ($app) {
            return new ZohoCrmService($app['config']['zoho-crm']);
        });

        $this->app->alias('zoho-crm', ZohoCrmService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/zoho-crm.php' => config_path('zoho-crm.php'),
            ], 'zoho-crm-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'zoho-crm-migrations');

            $this->commands([
                ZohoCrmTokenCommand::class,
                ZohoCrmTestCommand::class,
            ]);
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return ['zoho-crm', ZohoCrmService::class];
    }
}

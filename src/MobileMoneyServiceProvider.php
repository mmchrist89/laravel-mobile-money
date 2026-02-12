<?php

namespace MobileMoney;

use Illuminate\Support\ServiceProvider;
use MobileMoney\Services\MobileMoneyManager;

class MobileMoneyServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Publier la configuration
        $this->publishes([
            __DIR__ . '/Config/mobile-money.php' => config_path('mobile-money.php'),
        ], 'mobile-money-config');

        // Publier les migrations
        $this->publishes([
            __DIR__ . '/Database/Migrations/' => database_path('migrations'),
        ], 'mobile-money-migrations');

        // Charger les migrations
        $this->loadMigrationsFrom(__DIR__ . '/Database/Migrations');

        // Publier les routes (optionnel)
        if (file_exists(__DIR__ . '/routes.php')) {
            $this->loadRoutesFrom(__DIR__ . '/routes.php');
        }
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Fusionner la configuration
        $this->mergeConfigFrom(
            __DIR__ . '/Config/mobile-money.php',
            'mobile-money'
        );

        // Enregistrer le service
        $this->app->singleton('mobile-money', function ($app) {
            return new MobileMoneyManager();
        });

        // Alias
        $this->app->alias('mobile-money', MobileMoneyManager::class);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return ['mobile-money', MobileMoneyManager::class];
    }
}

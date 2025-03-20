<?php

namespace Bruno\Mpesa\Providers;

use Illuminate\Support\ServiceProvider;
use Bruno\Mpesa\lib\MpesaHelper;

class MpesaServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__ . '/../Http/routes.php');
        
        // Register all views
        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'mpesa');
        
        // Register translations
        $this->loadTranslationsFrom(__DIR__ . '/../Resources/lang', 'mpesa');

        // Make views publishable
        $this->publishes([
            __DIR__ . '/../Resources/views' => resource_path('views/vendor/mpesa'),
            __DIR__ . '/../Resources/lang' => resource_path('lang/vendor/mpesa'),
            __DIR__ . '/../Config/paymentmethods.php' => config_path('payment_methods.php'),
            __DIR__ . '/../Config/system.php' => config_path('core.php'),
        ], 'mpesa-payment');

        // Register payment method view in Bagisto checkout
        $this->app->view->composer(['shop::checkout.payment'], function ($view) {
            $view->with('mpesa', new \Bruno\Mpesa\Payment\Mpesa);
        });
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->registerConfig();
        
        // Register MpesaHelper as singleton
        $this->app->singleton(MpesaHelper::class, function ($app) {
            return new MpesaHelper();
        });
    }
    
    /**
     * Register package config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/paymentmethods.php', 'payment_methods'
        );

        $this->mergeConfigFrom(
            dirname(__DIR__) . '/Config/system.php', 'core'
        );
    }
} 
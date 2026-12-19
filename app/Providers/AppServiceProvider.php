<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Contracts\CommerceGateway::class, function () {
            return match (config('commerce.driver')) {
                'demo' => new \App\Services\DemoCommerceGateway,
                'http' => new \App\Services\HttpCommerceGateway,
                'core' => new \App\Services\CoreStorefrontGateway,
                default => throw new \App\Exceptions\CommerceUnavailable('Proveedor comercial no válido.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $view->with('site', \App\Models\SiteContent::current());
        });
    }
}

<?php

namespace App\Providers;

use App\Integrations\ArabCare\Contracts\InventoryIntegrationInterface;
use App\Integrations\ArabCare\MockInventoryAdapter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InventoryIntegrationInterface::class,
            function ($app) {
                $driver = $app['config']->get('inventory.driver');

                if ($driver === 'mock') {
                    if ($app->environment('production')) {
                        throw new RuntimeException(
                            'Mock inventory adapter cannot be used in production.'
                        );
                    }

                    return $app->make(MockInventoryAdapter::class);
                }

                throw new RuntimeException(
                    "Unsupported inventory driver: {$driver}"
                );
            }
        );
    }

    public function boot(): void
    {
        //
    }
}
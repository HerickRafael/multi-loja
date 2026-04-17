<?php

namespace App\Providers;

use App\Contracts\InventoryResolverInterface;
use App\Contracts\ShippingProviderInterface;
use App\Services\CircuitBreaker\CircuitBreaker;
use App\Services\Inventory\InventoryConfidenceEngine;
use App\Services\Shipping\Providers\ContingencyProvider;
use App\Services\Shipping\Providers\CorreiosProvider;
use App\Services\Shipping\Providers\FrenetProvider;
use App\Services\Shipping\Providers\LitoralShippingProvider;
use App\Services\Shipping\ShippingEngine;
use App\Services\Shipping\SupplierShippingComparator;
use App\Services\Supplier\SupplierAdapterManager;
use Illuminate\Support\ServiceProvider;

class SupplierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Supplier Adapter Manager (singleton)
        $this->app->singleton(SupplierAdapterManager::class, fn () => new SupplierAdapterManager());

        $this->app->singleton(CircuitBreaker::class, fn () => new CircuitBreaker());

        $this->app->singleton(InventoryResolverInterface::class, InventoryConfidenceEngine::class);
        $this->app->singleton(InventoryConfidenceEngine::class, fn () => new InventoryConfidenceEngine());

        $this->app->singleton(FrenetProvider::class, fn () => new FrenetProvider());
        $this->app->singleton(CorreiosProvider::class, fn () => new CorreiosProvider());
        $this->app->singleton(ContingencyProvider::class, fn () => new ContingencyProvider());
        $this->app->singleton(LitoralShippingProvider::class, fn () => new LitoralShippingProvider());

        $this->app->singleton(ShippingEngine::class, function ($app) {
            $engine = new ShippingEngine(
                circuitBreaker: $app->make(CircuitBreaker::class),
            );

            foreach (config('shipping.fallback_order', ['frenet', 'correios']) as $name) {
                $provider = match ($name) {
                    'litoral' => $app->make(LitoralShippingProvider::class),
                    'frenet' => $app->make(FrenetProvider::class),
                    'correios' => $app->make(CorreiosProvider::class),
                    'contingency' => $app->make(ContingencyProvider::class),
                    default => null,
                };

                if ($provider instanceof ShippingProviderInterface) {
                    $engine->registerProvider($provider);
                }
            }

            return $engine;
        });

        $this->app->singleton(SupplierShippingComparator::class, function ($app) {
            return new SupplierShippingComparator(
                adapters: $app->make(SupplierAdapterManager::class),
                circuitBreaker: $app->make(CircuitBreaker::class),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}

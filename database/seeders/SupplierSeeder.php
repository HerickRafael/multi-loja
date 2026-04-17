<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('suppliers.adapters', []) as $slug => $config) {
            Supplier::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $config['name'] ?? Str::of($slug)->replace('-', ' ')->headline()->toString(),
                    'base_url' => $config['base_url'] ?? '',
                    'enabled' => (bool) ($config['enabled'] ?? true),
                    'shipping_enabled' => (bool) data_get($config, 'shipping.enabled', false),
                    'shipping_compare_only' => (bool) data_get($config, 'shipping.compare_only', true),
                    'meta' => [
                        'driver' => $config['driver'] ?? null,
                    ],
                ],
            );
        }
    }
}
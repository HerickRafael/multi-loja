<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\Inventory\InventoryConfidenceEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncInventoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600;

    public function __construct(
        private readonly string $supplierSlug,
    ) {}

    public function handle(InventoryConfidenceEngine $engine): void
    {
        $supplier = Supplier::where('slug', $this->supplierSlug)->firstOrFail();

        $products = Product::where('supplier_id', $supplier->id)->get();
        $processed = 0;

        foreach ($products as $product) {
            $latestSnapshot = $product->inventorySnapshots()->latest()->first();

            if (! $latestSnapshot) {
                continue;
            }

            $signals = $latestSnapshot->signals ?? [];
            $engine->resolve($product, $signals);
            $processed++;
        }

        Log::info("[SyncInventory] {$processed} produtos recalculados para {$this->supplierSlug}");
    }

    public function tags(): array
    {
        return ['inventory', "supplier:{$this->supplierSlug}"];
    }
}

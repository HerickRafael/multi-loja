<?php

namespace App\Services\Inventory;

use App\Listeners\NotifyBackInStockSubscribers;
use App\Models\InventorySnapshot;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\StockSyncLog;
use App\Services\Inventory\PriorityScoreEngine;
use App\Services\Supplier\Litoral\LitoralStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockManager
{
    private const LOW_STOCK_THRESHOLD = 3;

    public function __construct(
        private LitoralStockService $stockService,
    ) {}

    /**
     * Sync stock for a single product with full logging and alert generation.
     */
    public function syncProduct(Product $product, string $source = 'auto'): ?InventorySnapshot
    {
        $previousSnapshot = $product->latestInventory;
        $startTime = microtime(true);
        $syncLog = new StockSyncLog([
            'product_id'        => $product->id,
            'quantity_before'   => $previousSnapshot?->quantity_observed,
            'confidence_before' => $previousSnapshot?->confidence instanceof \App\Enums\StockConfidence
                ? $previousSnapshot->confidence->value
                : $previousSnapshot?->confidence,
            'available_before'  => $previousSnapshot?->available,
            'source'            => $source,
        ]);

        try {
            $stockData = $this->stockService->fetchStockFresh($product);

            $responseMs = (int) ((microtime(true) - $startTime) * 1000);
            $syncLog->response_time_ms = $responseMs;

            if ($stockData === null) {
                $syncLog->success = false;
                $syncLog->error_message = 'Failed to fetch stock data';
                $syncLog->save();
                $this->createAlert($product, StockAlert::TYPE_SYNC_FAILED, StockAlert::SEVERITY_WARNING,
                    "Falha ao consultar estoque de {$product->name}");
                return null;
            }

            $snapshot = InventorySnapshot::create([
                'product_id'        => $product->id,
                'available'         => $stockData['available'],
                'quantity_observed' => $stockData['quantity'],
                'confidence'        => $stockData['confidence'],
                'source'            => 'litoral_realtime',
                'signals'           => $stockData['signals'],
                'extractor_version' => 'stock_v2',
            ]);

            $syncLog->quantity_after = $stockData['quantity'];
            $syncLog->confidence_after = $stockData['confidence'];
            $syncLog->available_after = $stockData['available'];
            $syncLog->variants_data = $stockData['variants'] ?? null;
            $syncLog->success = true;
            $syncLog->save();

            $this->processAlerts($product, $previousSnapshot, $snapshot);

            // Detect abrupt stock decay → boost OI for priority queue
            $this->detectStockDecay($product, $previousSnapshot, $snapshot);

            return $snapshot;
        } catch (\Throwable $e) {
            $syncLog->success = false;
            $syncLog->error_message = $e->getMessage();
            $syncLog->response_time_ms = (int) ((microtime(true) - $startTime) * 1000);
            $syncLog->save();

            Log::error('[StockManager] Sync failed', [
                'product_id' => $product->id,
                'error'      => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Batch sync stock for multiple products.
     */
    public function syncBatch(array $productIds, string $source = 'batch', int $delayMs = 500): array
    {
        $stats = ['success' => 0, 'failed' => 0, 'in_stock' => 0, 'out_of_stock' => 0, 'low_stock' => 0];
        $products = Product::whereIn('id', $productIds)->where('active', true)->get();

        foreach ($products as $product) {
            $snapshot = $this->syncProduct($product, $source);

            if ($snapshot) {
                $stats['success']++;
                if ($snapshot->available) {
                    $stats['in_stock']++;
                    if ($snapshot->quantity_observed <= self::LOW_STOCK_THRESHOLD) {
                        $stats['low_stock']++;
                    }
                } else {
                    $stats['out_of_stock']++;
                }
            } else {
                $stats['failed']++;
            }

            usleep($delayMs * 1000);
        }

        return $stats;
    }

    /**
     * Get comprehensive inventory stats.
     */
    public function getStats(): array
    {
        $subquery = DB::raw('(SELECT DISTINCT ON (product_id) * FROM inventory_snapshots ORDER BY product_id, created_at DESC) as latest');

        $activeProductIds = Product::where('active', true)->pluck('id');

        return [
            'total_products'     => $activeProductIds->count(),
            'in_stock'           => DB::table($subquery)->whereIn('product_id', $activeProductIds)->where('available', true)->count(),
            'out_of_stock'       => DB::table($subquery)->whereIn('product_id', $activeProductIds)->where('available', false)->count(),
            'low_stock'          => DB::table($subquery)->whereIn('product_id', $activeProductIds)->where('available', true)
                                        ->where('quantity_observed', '<=', self::LOW_STOCK_THRESHOLD)->count(),
            'never_synced'       => Product::where('active', true)
                                        ->whereDoesntHave('inventorySnapshots')->count(),
            'stale_stock'        => $this->getStaleCount(),
            'alerts_unresolved'  => StockAlert::unresolved()->count(),
            'alerts_critical'    => StockAlert::unresolved()->critical()->count(),
            'syncs_today'        => StockSyncLog::where('created_at', '>=', now()->startOfDay())->count(),
            'syncs_failed_today' => StockSyncLog::where('created_at', '>=', now()->startOfDay())
                                        ->where('success', false)->count(),
            'avg_response_ms'    => (int) StockSyncLog::where('created_at', '>=', now()->subDay())
                                        ->where('success', true)->avg('response_time_ms'),
        ];
    }

    /**
     * Get products with stale inventory data.
     */
    public function getStaleCount(): int
    {
        $staleMinutes = (int) config('inventory.stale_after_minutes', 30);
        $cutoff = now()->subMinutes($staleMinutes);

        // Count active products whose MOST RECENT snapshot is older than the cutoff
        return Product::where('active', true)
            ->whereHas('inventorySnapshots')
            ->whereDoesntHave('inventorySnapshots', function ($q) use ($cutoff) {
                $q->where('created_at', '>=', $cutoff);
            })
            ->count();
    }

    private function processAlerts(Product $product, ?InventorySnapshot $before, InventorySnapshot $after): void
    {
        $qty = $after->quantity_observed ?? 0;
        $wasBefore = $before?->available ?? false;
        $isNow = $after->available;

        // Out of stock
        if ($wasBefore && !$isNow) {
            StockAlert::where('product_id', $product->id)
                ->whereIn('type', [StockAlert::TYPE_LOW_STOCK])
                ->unresolved()
                ->update(['resolved' => true, 'resolved_at' => now()]);

            $this->createAlert($product, StockAlert::TYPE_OUT_OF_STOCK, StockAlert::SEVERITY_CRITICAL,
                "{$product->name} ficou sem estoque (era {$before?->quantity_observed})");
        }

        // Back in stock
        if (!$wasBefore && $isNow) {
            StockAlert::where('product_id', $product->id)
                ->whereIn('type', [StockAlert::TYPE_OUT_OF_STOCK])
                ->unresolved()
                ->update(['resolved' => true, 'resolved_at' => now()]);

            $this->createAlert($product, StockAlert::TYPE_BACK_IN_STOCK, StockAlert::SEVERITY_INFO,
                "{$product->name} voltou ao estoque ({$qty} un.)",
                ['quantity' => $qty]);

            // Notify "avise-me" subscribers
            try {
                app(NotifyBackInStockSubscribers::class)->handle($product, $qty);
            } catch (\Throwable $e) {
                Log::warning('[StockManager] Failed to notify back-in-stock subscribers', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Low stock
        if ($isNow && $qty > 0 && $qty <= self::LOW_STOCK_THRESHOLD) {
            $existingLow = StockAlert::where('product_id', $product->id)
                ->where('type', StockAlert::TYPE_LOW_STOCK)
                ->unresolved()
                ->exists();

            if (!$existingLow) {
                $this->createAlert($product, StockAlert::TYPE_LOW_STOCK, StockAlert::SEVERITY_WARNING,
                    "{$product->name} com estoque baixo ({$qty} un.)",
                    ['quantity' => $qty, 'threshold' => self::LOW_STOCK_THRESHOLD]);
            }
        }

        // Resolve low stock if recovered
        if ($isNow && $qty > self::LOW_STOCK_THRESHOLD) {
            StockAlert::where('product_id', $product->id)
                ->where('type', StockAlert::TYPE_LOW_STOCK)
                ->unresolved()
                ->update(['resolved' => true, 'resolved_at' => now()]);
        }
    }

    private function createAlert(Product $product, string $type, string $severity, string $message, array $context = []): void
    {
        StockAlert::create([
            'product_id' => $product->id,
            'type'       => $type,
            'severity'   => $severity,
            'message'    => $message,
            'context'    => $context ?: null,
        ]);
    }

    /**
     * Detect abrupt stock decay (>50% drop) and boost OI in priority queue.
     */
    private function detectStockDecay(Product $product, ?InventorySnapshot $before, InventorySnapshot $after): void
    {
        if (! $before || $before->quantity_observed === null || $before->quantity_observed <= 0) {
            return;
        }

        $previousQty = $before->quantity_observed;
        $currentQty = $after->quantity_observed ?? 0;
        $dropPercent = (($previousQty - $currentQty) / $previousQty) * 100;

        if ($dropPercent >= 50) {
            try {
                app(PriorityScoreEngine::class)->boostOperationalImpact($product->id, min(100, $dropPercent));

                Log::warning('[StockManager] Abrupt stock decay detected, OI boosted', [
                    'product_id' => $product->id,
                    'previous'   => $previousQty,
                    'current'    => $currentQty,
                    'drop'       => round($dropPercent, 1) . '%',
                ]);
            } catch (\Throwable) {
                // PriorityScoreEngine may not be available yet
            }
        }
    }
}

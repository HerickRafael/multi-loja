<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\ProductDemandHistory;
use App\Models\ProductScore;
use App\Models\StockSyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Motor de pontuação de prioridade para scraping baseado em ABC analysis.
 *
 * PS = W1 × VS + W2 × ES + W3 × OI
 *
 * VS (Value Score):       Velocidade de vendas × preço unitário (normalizado 0-100)
 * ES (Effort Score):      Inverso da taxa de falha de scraping (menos falhas = maior)
 * OI (Operational Impact): Velocidade de decaimento do estoque (queda brusca = alto)
 */
class PriorityScoreEngine
{
    private const REDIS_QUEUE_KEY = 'multiloja:scraping:priority_queue';

    /**
     * Recalcula scores de todos os produtos ativos.
     */
    public function recalculateAll(): array
    {
        $weights = config('inventory.priority_weights', [
            'value' => 0.5, 'effort' => 0.2, 'operational' => 0.3,
        ]);

        $products = Product::where('active', true)
            ->with(['latestPrice', 'latestInventory'])
            ->get();

        if ($products->isEmpty()) {
            return ['processed' => 0];
        }

        // Precompute batch data
        $productIds = $products->pluck('id')->all();
        $demandData = $this->batchDemandScores($productIds);
        $effortData = $this->batchEffortScores($productIds);
        $impactData = $this->batchOperationalImpact($productIds);

        // Normalize VS to 0-100
        $maxVS = max(1, max(array_values($demandData)) ?: 1);

        $scores = [];
        $now = now();

        foreach ($products as $product) {
            $rawVS = $demandData[$product->id] ?? 0;
            $vs = ($rawVS / $maxVS) * 100;
            $es = $effortData[$product->id] ?? 100; // default: no failures
            $oi = $impactData[$product->id] ?? 0;

            $ps = ($weights['value'] * $vs)
                + ($weights['effort'] * $es)
                + ($weights['operational'] * $oi);

            $scores[$product->id] = [
                'vs' => round($vs, 2),
                'es' => round($es, 2),
                'oi' => round($oi, 2),
                'ps' => round($ps, 2),
            ];
        }

        // Assign ABC categories based on PS percentiles
        $thresholds = config('inventory.abc_thresholds', [
            'a_percentile' => 15, 'b_percentile' => 50,
        ]);
        $totalCount = count($scores);

        // Assign ABC by rank (index-based), not by threshold value.
        // This guarantees proper distribution even when all scores are equal.
        $sortedIds = collect($scores)
            ->sortByDesc('ps')
            ->keys()
            ->values();

        $aCount = (int) ceil($totalCount * $thresholds['a_percentile'] / 100);
        $bCount = (int) ceil($totalCount * ($thresholds['b_percentile'] - $thresholds['a_percentile']) / 100);

        $abcByProduct = [];
        foreach ($sortedIds as $rank => $productId) {
            if ($rank < $aCount) {
                $abcByProduct[$productId] = 'A';
            } elseif ($rank < $aCount + $bCount) {
                $abcByProduct[$productId] = 'B';
            } else {
                $abcByProduct[$productId] = 'C';
            }
        }

        // Bulk upsert
        $intervals = config('inventory.sync_intervals_minutes', [
            'A' => 10, 'B' => 60, 'C' => 360,
        ]);

        foreach ($scores as $productId => $s) {
            $category = $abcByProduct[$productId] ?? 'C';
            $interval = $intervals[$category] ?? 360;

            ProductScore::updateOrCreate(
                ['product_id' => $productId],
                [
                    'value_score' => $s['vs'],
                    'effort_score' => $s['es'],
                    'operational_impact' => $s['oi'],
                    'priority_score' => $s['ps'],
                    'abc_category' => $category,
                    'next_sync_at' => $now->copy()->addMinutes($interval),
                    'recalculated_at' => $now,
                ],
            );
        }

        // Update Redis sorted set
        $this->rebuildRedisPriorityQueue($scores);

        $catCounts = array_count_values(array_values($abcByProduct));

        Log::info('[PriorityScore] Recalculated all scores', [
            'total' => count($scores),
            'A' => $catCounts['A'] ?? 0,
            'B' => $catCounts['B'] ?? 0,
            'C' => $catCounts['C'] ?? 0,
        ]);

        return [
            'processed' => count($scores),
            'categories' => [
                'A' => $catCounts['A'] ?? 0,
                'B' => $catCounts['B'] ?? 0,
                'C' => $catCounts['C'] ?? 0,
            ],
        ];
    }

    /**
     * Boost OI de um produto específico (chamado quando decaimento brusco detectado).
     */
    public function boostOperationalImpact(int $productId, float $oiValue = 100.0): void
    {
        $score = ProductScore::where('product_id', $productId)->first();
        if (! $score) {
            return;
        }

        $weights = config('inventory.priority_weights', [
            'value' => 0.5, 'effort' => 0.2, 'operational' => 0.3,
        ]);

        $score->update([
            'operational_impact' => $oiValue,
            'priority_score' => ($weights['value'] * $score->value_score)
                + ($weights['effort'] * $score->effort_score)
                + ($weights['operational'] * $oiValue),
            'next_sync_at' => now(), // sync immediately
        ]);

        // Update Redis sorted set for this product
        try {
            Redis::zadd(self::REDIS_QUEUE_KEY, $score->priority_score, $productId);
        } catch (\Throwable) {
            // Redis unavailable — DB is the source of truth
        }
    }

    /**
     * Pop the next highest-priority product from the Redis queue.
     */
    public function popNextProduct(): ?int
    {
        try {
            $result = Redis::zpopmax(self::REDIS_QUEUE_KEY, 1);
            if (! empty($result)) {
                return (int) array_key_first($result);
            }
        } catch (\Throwable) {
            // Fallback to DB
        }

        // DB fallback: get highest priority product due for sync
        $score = ProductScore::where('next_sync_at', '<=', now())
            ->orderByDesc('priority_score')
            ->first();

        return $score?->product_id;
    }

    /**
     * Get next batch of products to sync, ordered by priority.
     */
    public function getNextBatch(int $limit = 50): array
    {
        return ProductScore::where('next_sync_at', '<=', now())
            ->orderByDesc('priority_score')
            ->limit($limit)
            ->pluck('product_id')
            ->all();
    }

    // ─── Internal calculations ───────────────────────────────

    /**
     * VS: Value Score = avg daily sales × unit price (raw, not normalized).
     */
    private function batchDemandScores(array $productIds): array
    {
        $windowDays = (int) config('inventory.demand_history_window_days', 30);

        $demands = ProductDemandHistory::whereIn('product_id', $productIds)
            ->where('date', '>=', now()->subDays($windowDays)->toDateString())
            ->groupBy('product_id')
            ->select('product_id', DB::raw('AVG(quantity_sold - quantity_returned) as avg_daily'))
            ->pluck('avg_daily', 'product_id');

        $prices = DB::table('product_prices')
            ->whereIn('product_id', $productIds)
            ->whereIn('id', function ($q) {
                $q->select(DB::raw('MAX(id)'))
                    ->from('product_prices')
                    ->groupBy('product_id');
            })
            ->selectRaw('product_id, COALESCE(price_pix, price_full, 0) as unit_price')
            ->pluck('unit_price', 'product_id');

        $result = [];
        foreach ($productIds as $id) {
            $avgDaily = (float) ($demands[$id] ?? 0);
            $price = (float) ($prices[$id] ?? 0);
            $result[$id] = max(0, $avgDaily * $price);
        }

        return $result;
    }

    /**
     * ES: Effort Score = 100 × (1 - failure_rate). More failures = lower score.
     */
    private function batchEffortScores(array $productIds): array
    {
        $stats = StockSyncLog::whereIn('product_id', $productIds)
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('product_id')
            ->select(
                'product_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN success = false THEN 1 ELSE 0 END) as failures'),
            )
            ->get()
            ->keyBy('product_id');

        $result = [];
        foreach ($productIds as $id) {
            $stat = $stats->get($id);
            if ($stat && $stat->total > 0) {
                $failureRate = $stat->failures / $stat->total;
                $result[$id] = round(100 * (1 - $failureRate), 2);
            } else {
                $result[$id] = 100; // no data = assume no failures
            }
        }

        return $result;
    }

    /**
     * OI: Operational Impact based on stock decay velocity.
     * Compares last 2 snapshots. Drop > 50% → OI = 100.
     */
    private function batchOperationalImpact(array $productIds): array
    {
        $result = [];

        // Get last 2 snapshots per product
        $snapshots = DB::select("
            SELECT product_id, quantity_observed, rn FROM (
                SELECT product_id, quantity_observed,
                       ROW_NUMBER() OVER (PARTITION BY product_id ORDER BY created_at DESC) as rn
                FROM inventory_snapshots
                WHERE product_id = ANY(?)
            ) sub WHERE rn <= 2
        ", ['{' . implode(',', $productIds) . '}']);

        $byProduct = collect($snapshots)->groupBy('product_id');

        foreach ($productIds as $id) {
            $group = $byProduct->get($id);
            if (! $group || $group->count() < 2) {
                $result[$id] = 0;
                continue;
            }

            $current = $group->firstWhere('rn', 1)?->quantity_observed ?? 0;
            $previous = $group->firstWhere('rn', 2)?->quantity_observed ?? 0;

            if ($previous > 0) {
                $dropPercent = (($previous - $current) / $previous) * 100;
                // Linear scale: 50% drop = OI 50, 100% drop = OI 100
                $result[$id] = max(0, min(100, round($dropPercent, 2)));
            } else {
                $result[$id] = 0;
            }
        }

        return $result;
    }

    private function rebuildRedisPriorityQueue(array $scores): void
    {
        try {
            Redis::del(self::REDIS_QUEUE_KEY);

            $key = self::REDIS_QUEUE_KEY;
            Redis::pipeline(function ($pipe) use ($scores, $key) {
                foreach ($scores as $productId => $s) {
                    $pipe->zadd($key, $s['ps'], $productId);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('[PriorityScore] Redis queue rebuild failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}

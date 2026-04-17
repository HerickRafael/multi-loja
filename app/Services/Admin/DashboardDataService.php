<?php

namespace App\Services\Admin;

use App\Models\Cart;
use App\Models\CircuitBreakerState;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductDemandHistory;
use App\Models\ProductPrice;
use App\Models\ProductScore;
use App\Models\ScrapingJob;
use App\Models\StockAlert;
use App\Models\StockSyncLog;
use App\Services\Inventory\SafetyStockCalculator;
use App\Services\Inventory\StockManager;
use App\Services\Scraping\ProxyManager;
use Illuminate\Support\Facades\DB;

class DashboardDataService
{
    public function __construct(
        private readonly StockManager $stockManager,
        private readonly SafetyStockCalculator $safetyStockCalculator,
        private readonly ProxyManager $proxyManager,
    ) {}

    // ─── Módulo 1: Saúde do Scraping ───────────────────────────

    public function getScrapingHealth(int $hours = 24): array
    {
        $windowStart = now()->subHours($hours);

        $byStatus = ScrapingJob::query()
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $total24h = ScrapingJob::where('updated_at', '>=', $windowStart)->count();
        $success24h = ScrapingJob::where('status', 'done')
            ->where('updated_at', '>=', $windowStart)->count();

        $stuck = ScrapingJob::where('status', 'processing')
            ->where('last_attempted_at', '<', now()->subMinutes(10))
            ->count();

        // Recent failures with error detail
        $recentFailures = ScrapingJob::where('status', 'failed')
            ->latest('updated_at')
            ->take(5)
            ->get(['id', 'url', 'last_error', 'attempts', 'updated_at'])
            ->map(fn ($j) => [
                'id' => $j->id,
                'url' => $j->url,
                'error' => \Illuminate\Support\Str::limit($j->last_error ?? '', 120),
                'attempts' => $j->attempts,
                'at' => $j->updated_at->diffForHumans(),
            ]);

        return [
            'pending' => $byStatus['pending'] ?? 0,
            'processing' => $byStatus['processing'] ?? 0,
            'done' => $byStatus['done'] ?? 0,
            'failed' => $byStatus['failed'] ?? 0,
            'success_rate_24h' => $total24h > 0 ? round($success24h / $total24h * 100, 1) : 100,
            'stuck_jobs' => $stuck,
            'recent_failures' => $recentFailures,
        ];
    }

    public function getCircuitBreakerStatus(): array
    {
        return CircuitBreakerState::all()->map(fn ($cb) => [
            'service_key' => $cb->service_key,
            'state' => $cb->state->value,
            'failure_count' => $cb->failure_count,
            'success_count' => $cb->success_count,
            'total_requests' => $cb->total_requests,
            'last_failure_at' => $cb->last_failure_at?->diffForHumans(),
            'opened_at' => $cb->opened_at?->diffForHumans(),
        ])->all();
    }

    public function getJitMetrics(int $hours = 24): array
    {
        $windowStart = now()->subHours($hours);

        $syncs = StockSyncLog::where('created_at', '>=', $windowStart)
            ->whereNotNull('response_time_ms')
            ->get(['response_time_ms', 'success', 'source']);

        if ($syncs->isEmpty()) {
            return [
                'avg_latency_ms' => 0,
                'p95_latency_ms' => 0,
                'success_rate' => 100,
                'total_syncs' => 0,
                'failed_syncs' => 0,
                'fallback_rate' => 0,
                'latency_series' => [],
            ];
        }

        $latencies = $syncs->pluck('response_time_ms')->sort()->values();
        $p95Index = (int) floor($latencies->count() * 0.95);

        $successful = $syncs->where('success', true)->count();
        $total = $syncs->count();

        // fallback = syncs where source contains "fallback" or "cache"
        $fallbacks = $syncs->filter(fn ($s) => str_contains($s->source ?? '', 'fallback')
            || str_contains($s->source ?? '', 'cache'))->count();

        // Last 50 latency points for sparkline
        $latencySeries = StockSyncLog::where('created_at', '>=', $windowStart)
            ->whereNotNull('response_time_ms')
            ->where('success', true)
            ->latest()
            ->take(50)
            ->pluck('response_time_ms')
            ->reverse()
            ->values()
            ->all();

        return [
            'avg_latency_ms' => (int) $latencies->avg(),
            'p95_latency_ms' => (int) ($latencies[$p95Index] ?? $latencies->last()),
            'success_rate' => round($successful / $total * 100, 1),
            'total_syncs' => $total,
            'failed_syncs' => $total - $successful,
            'fallback_rate' => $total > 0 ? round($fallbacks / $total * 100, 1) : 0,
            'latency_series' => $latencySeries,
        ];
    }

    public function getProxyHealth(): array
    {
        $totalProxies = count(config('scraping.proxies', []));
        $envCount = count(array_filter(explode(',', env('PROXY_URLS', ''))));
        $totalProxies += $envCount;

        return [
            'total' => $totalProxies,
            'available' => $this->proxyManager->availableCount(),
            'in_cooldown' => max(0, $totalProxies - $this->proxyManager->availableCount()),
            'has_proxies' => $this->proxyManager->hasProxies(),
        ];
    }

    // ─── Módulo 2: Estoque Inteligente ─────────────────────────

    public function getInventorySummary(): array
    {
        $stats = $this->stockManager->getStats();

        $abcDistribution = ProductScore::query()
            ->selectRaw("abc_category, COUNT(*) as cnt")
            ->groupBy('abc_category')
            ->pluck('cnt', 'abc_category')
            ->all();

        return array_merge($stats, [
            'abc_a' => $abcDistribution['A'] ?? 0,
            'abc_b' => $abcDistribution['B'] ?? 0,
            'abc_c' => $abcDistribution['C'] ?? 0,
        ]);
    }

    public function getSafetyStockTable(int $limit = 50): array
    {
        $baseQuery = Product::where('active', true)
            ->whereHas('latestInventory', fn ($q) => $q
                ->whereNotNull('quantity_observed')
                ->where('quantity_observed', '>', 0)
                ->where('available', true));

        $eligibleProductIds = (clone $baseQuery)->pluck('id');
        if ($eligibleProductIds->isEmpty()) {
            return [];
        }

        $perCategory = max(1, (int) floor($limit / 3));
        $selectedIds = collect();

        foreach (['A', 'B', 'C'] as $category) {
            $ids = ProductScore::query()
                ->where('abc_category', $category)
                ->whereIn('product_id', $eligibleProductIds)
                ->orderByDesc('priority_score')
                ->limit($perCategory)
                ->pluck('product_id');

            $selectedIds = $selectedIds->merge($ids);
        }

        $selectedIds = $selectedIds->unique()->values();

        if ($selectedIds->count() < $limit) {
            $remaining = (clone $baseQuery)
                ->whereNotIn('id', $selectedIds)
                ->latest('updated_at')
                ->take($limit - $selectedIds->count())
                ->pluck('id');

            $selectedIds = $selectedIds->merge($remaining)->unique()->take($limit)->values();
        } else {
            $selectedIds = $selectedIds->take($limit)->values();
        }

        $products = Product::whereIn('id', $selectedIds)
            ->with(['latestInventory', 'latestPrice'])
            ->get()
            ->sortBy(fn ($product) => $selectedIds->search($product->id))
            ->values();

        $scoresByProduct = ProductScore::query()
            ->whereIn('product_id', $selectedIds)
            ->pluck('abc_category', 'product_id');

        $rows = [];
        foreach ($products as $product) {
            $qty = $product->latestInventory->quantity_observed;
            $explanation = $this->safetyStockCalculator->explain($product, $qty);

            $rows[] = [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->external_id,
                'real_stock' => $qty,
                'safety_margin' => $explanation['safety_stock'],
                'virtual_stock' => $explanation['effective_qty'],
                'method' => $explanation['method'],
                'abc' => $scoresByProduct[$product->id] ?? '—',
                'available' => $product->latestInventory->available ?? false,
                'confidence' => $product->latestInventory->confidence ?? 'low',
            ];
        }

        return $rows;
    }

    public function getActiveAlerts(): array
    {
        $counts = StockAlert::unresolved()
            ->selectRaw("severity, COUNT(*) as cnt")
            ->groupBy('severity')
            ->pluck('cnt', 'severity')
            ->all();

        $alerts = StockAlert::unresolved()
            ->with('product:id,name')
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
            ->take(15)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'type' => $a->type,
                'severity' => $a->severity,
                'message' => $a->message,
                'product_name' => $a->product?->name,
                'created_at' => $a->created_at->diffForHumans(),
            ]);

        return [
            'total' => array_sum($counts),
            'critical' => $counts['critical'] ?? 0,
            'warning' => $counts['warning'] ?? 0,
            'info' => $counts['info'] ?? 0,
            'items' => $alerts,
        ];
    }

    // ─── Módulo 3: Inteligência de Preços ──────────────────────

    public function getPriceChanges(int $limit = 10, int $days = 7): array
    {
        // Get latest and previous price for each product that had a price change recently
        $changes = DB::select("
            WITH ranked AS (
                SELECT pp.*,
                       p.name AS product_name,
                       ROW_NUMBER() OVER (PARTITION BY pp.product_id ORDER BY pp.created_at DESC) as rn
                FROM product_prices pp
                JOIN products p ON p.id = pp.product_id
                WHERE pp.created_at >= ?
            )
            SELECT
                r1.product_id, r1.product_name,
                r1.price_pix  AS current_pix,
                r2.price_pix  AS previous_pix,
                r1.price_full AS current_full,
                r2.price_full AS previous_full,
                r1.created_at
            FROM ranked r1
            LEFT JOIN ranked r2 ON r2.product_id = r1.product_id AND r2.rn = 2
            WHERE r1.rn = 1
              AND r2.price_pix IS NOT NULL
              AND r1.price_pix != r2.price_pix
            ORDER BY r1.created_at DESC
            LIMIT ?
        ", [now()->subDays($days)->toDateTimeString(), $limit]);

        return collect($changes)->map(function ($row) {
            $variation = $row->previous_pix > 0
                ? round(($row->current_pix - $row->previous_pix) / $row->previous_pix * 100, 1)
                : 0;

            return [
                'product_id' => $row->product_id,
                'product_name' => $row->product_name,
                'current_pix' => (float) $row->current_pix,
                'previous_pix' => (float) $row->previous_pix,
                'current_full' => (float) $row->current_full,
                'previous_full' => (float) $row->previous_full,
                'variation_pct' => $variation,
                'at' => \Carbon\Carbon::parse($row->created_at)->diffForHumans(),
            ];
        })->all();
    }

    public function getPriceHistoryForChart(int $limit = 5, int $days = 30): array
    {
        // Top products by demand for chart
        $topProductIds = ProductDemandHistory::query()
            ->where('date', '>=', now()->subDays($days))
            ->selectRaw('product_id, SUM(quantity_sold) as total')
            ->groupBy('product_id')
            ->orderByDesc('total')
            ->take($limit)
            ->pluck('product_id')
            ->all();

        if (empty($topProductIds)) {
            $topProductIds = Product::where('active', true)->take($limit)->pluck('id')->all();
        }

        $datasets = [];
        foreach ($topProductIds as $pid) {
            $product = Product::find($pid);
            if (! $product) {
                continue;
            }

            $prices = ProductPrice::where('product_id', $pid)
                ->where('created_at', '>=', now()->subDays($days))
                ->orderBy('created_at')
                ->get(['price_pix', 'price_full', 'price_card', 'created_at'])
                ->map(fn ($p) => [
                    'date' => $p->created_at->format('d/m'),
                    'pix' => (float) $p->price_pix,
                    'full' => (float) $p->price_full,
                    'card' => (float) $p->price_card,
                ]);

            $datasets[] = [
                'product_id' => $pid,
                'product_name' => \Illuminate\Support\Str::limit($product->name, 30),
                'prices' => $prices,
            ];
        }

        return $datasets;
    }

    public function getHighDemandLowStock(int $limit = 10, int $days = 30): array
    {
        return DB::select("
            SELECT
                p.id, p.name,
                COALESCE(d.total_sold, 0) as demand_30d,
                COALESCE(inv.quantity_observed, 0) as current_stock,
                inv.available
            FROM products p
            JOIN (
                SELECT product_id, SUM(quantity_sold) as total_sold
                FROM product_demand_history
                WHERE date >= ?
                GROUP BY product_id
                HAVING SUM(quantity_sold) > 0
            ) d ON d.product_id = p.id
            LEFT JOIN LATERAL (
                SELECT quantity_observed, available
                FROM inventory_snapshots
                WHERE product_id = p.id
                ORDER BY created_at DESC
                LIMIT 1
            ) inv ON TRUE
            WHERE p.active = true
            ORDER BY
                CASE WHEN inv.available = false THEN 0 ELSE 1 END,
                (COALESCE(d.total_sold, 0)::float / GREATEST(COALESCE(inv.quantity_observed, 1), 1)) DESC
            LIMIT ?
        ", [now()->subDays($days)->toDateString(), $limit]);
    }

    // ─── Módulo 4: KPIs E-commerce ─────────────────────────────

    public function getEcommerceKpis(int $days = 30): array
    {
        $now = now();
        $windowStart = $now->copy()->subDays($days);
        $last7d = $now->copy()->subDays(7);
        $today = $now->copy()->startOfDay();

        $revenue30d = (float) Order::where('status', Order::STATUS_PAID)
            ->where('created_at', '>=', $windowStart)
            ->sum('total_amount');

        $paidOrders30d = Order::where('status', Order::STATUS_PAID)
            ->where('created_at', '>=', $windowStart)
            ->count();

        $aov = $paidOrders30d > 0 ? round($revenue30d / $paidOrders30d, 2) : 0;

        $ordersToday = Order::where('created_at', '>=', $today)->count();

        // Conversion rate: carts that became orders / total carts (last 30d)
        $totalCarts = Cart::where('created_at', '>=', $windowStart)->count();
        $convertedCarts = Cart::where('created_at', '>=', $windowStart)
            ->whereNotNull('converted_at')
            ->count();
        $conversionRate = $totalCarts > 0 ? round($convertedCarts / $totalCarts * 100, 1) : 0;

        // Orders by status (funnel)
        $ordersByStatus = Order::query()
            ->selectRaw("status, COUNT(*) as cnt")
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        return [
            'revenue_30d' => $revenue30d,
            'revenue_7d' => (float) Order::where('status', Order::STATUS_PAID)
                ->where('created_at', '>=', $last7d)->sum('total_amount'),
            'aov' => $aov,
            'orders_today' => $ordersToday,
            'conversion_rate' => $conversionRate,
            'orders_by_status' => $ordersByStatus,
            'paid_orders_30d' => $paidOrders30d,
        ];
    }

    public function getCartAbandonment(int $days = 30): array
    {
        $windowStart = now()->subDays($days);

        $total = Cart::where('created_at', '>=', $windowStart)->count();
        $abandoned = Cart::where('created_at', '>=', $windowStart)
            ->whereNull('converted_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '<', now());
            })
            ->count();

        $rate = $total > 0 ? round($abandoned / $total * 100, 1) : 0;

        return [
            'total_carts' => $total,
            'abandoned' => $abandoned,
            'rate' => $rate,
        ];
    }

    public function getDemandTrends(int $days = 30): array
    {
        return ProductDemandHistory::query()
            ->where('date', '>=', now()->subDays($days)->toDateString())
            ->selectRaw("date, SUM(quantity_sold) as sold, SUM(quantity_returned) as returned")
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn ($r) => [
                'date' => \Carbon\Carbon::parse($r->date)->format('d/m'),
                'sold' => (int) $r->sold,
                'returned' => (int) $r->returned,
            ])
            ->all();
    }

    // ─── Live Polling (lightweight) ────────────────────────────

    public function getLiveData(): array
    {
        return [
            'circuit_breakers' => $this->getCircuitBreakerStatus(),
            'scraping' => [
                'pending' => ScrapingJob::where('status', 'pending')->count(),
                'processing' => ScrapingJob::where('status', 'processing')->count(),
                'failed' => ScrapingJob::where('status', 'failed')->count(),
                'stuck' => ScrapingJob::where('status', 'processing')
                    ->where('last_attempted_at', '<', now()->subMinutes(10))->count(),
            ],
            'jit' => [
                'avg_ms' => (int) StockSyncLog::where('created_at', '>=', now()->subHour())
                    ->where('success', true)->avg('response_time_ms'),
                'failed_1h' => StockSyncLog::where('created_at', '>=', now()->subHour())
                    ->where('success', false)->count(),
            ],
            'alerts' => [
                'critical' => StockAlert::unresolved()->where('severity', 'critical')->count(),
                'warning' => StockAlert::unresolved()->where('severity', 'warning')->count(),
                'total' => StockAlert::unresolved()->count(),
            ],
            'proxy' => [
                'available' => $this->proxyManager->availableCount(),
                'has_proxies' => $this->proxyManager->hasProxies(),
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}

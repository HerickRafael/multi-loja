<?php

namespace App\Services\Inventory;

use App\Enums\StockConfidence;
use App\Models\Product;
use App\Models\ProductDemandHistory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cálculo de estoque de segurança com 3 estratégias:
 *
 * 1. Fórmula estatística: Safety Stock = Z × σ × √L (quando histórico ≥ min_history_days)
 * 2. Regra dos 50%: floor(qty_observed * 0.50) (quando histórico < min_history_days)
 * 3. Buffer fixo: percentual de confidence (quando sem histórico algum)
 *
 * Onde:
 *   Z = z-score (1.65 para 95% service level)
 *   σ = desvio padrão da demanda diária
 *   L = lead time em dias
 */
class SafetyStockCalculator
{
    /**
     * Calcula o estoque de segurança para um produto.
     *
     * @return int Quantidade de unidades a reter como buffer
     */
    public function calculate(Product $product, ?int $quantityObserved = null): int
    {
        $cacheKey = "safety_stock:{$product->id}:" . ($quantityObserved ?? 'null');
        $ttl = 3600; // 1 hora

        return Cache::remember($cacheKey, $ttl, function () use ($product, $quantityObserved) {
            return $this->computeSafetyStock($product, $quantityObserved);
        });
    }

    /**
     * Calcula a quantidade efetiva disponível para venda.
     */
    public function effectiveQuantity(Product $product, int $quantityObserved): int
    {
        $safetyStock = $this->calculate($product, $quantityObserved);

        return max(0, $quantityObserved - $safetyStock);
    }

    /**
     * Retorna os detalhes do cálculo (para dashboard admin).
     */
    public function explain(Product $product, ?int $quantityObserved = null): array
    {
        $windowDays = (int) config('inventory.demand_history_window_days', 30);
        $minDays = (int) config('inventory.min_history_days', 14);
        $zScore = (float) config('inventory.z_score', 1.65);
        $leadTime = (float) config('inventory.lead_time_days', 1.0);

        $history = $this->getDemandHistory($product->id, $windowDays);
        $daysWithData = $history->count();

        if ($daysWithData >= $minDays) {
            $dailyDemands = $history->pluck('net_demand')->all();
            $sigma = $this->standardDeviation($dailyDemands);
            $safetyStock = (int) ceil($zScore * $sigma * sqrt($leadTime));

            return [
                'method' => 'statistical',
                'z_score' => $zScore,
                'sigma' => round($sigma, 4),
                'lead_time_days' => $leadTime,
                'safety_stock' => $safetyStock,
                'history_days' => $daysWithData,
                'avg_daily_demand' => round(collect($dailyDemands)->avg(), 2),
                'effective_qty' => $quantityObserved !== null
                    ? max(0, $quantityObserved - $safetyStock)
                    : null,
            ];
        }

        if ($daysWithData > 0) {
            $safetyStock = $quantityObserved !== null
                ? (int) floor($quantityObserved * 0.50)
                : 0;

            return [
                'method' => 'rule_of_50',
                'safety_stock' => $safetyStock,
                'history_days' => $daysWithData,
                'min_required' => $minDays,
                'effective_qty' => $quantityObserved !== null
                    ? max(0, $quantityObserved - $safetyStock)
                    : null,
            ];
        }

        $bufferPercent = (int) config('inventory.safety_buffer_percent', 20);
        $safetyStock = $quantityObserved !== null
            ? (int) ceil($quantityObserved * ($bufferPercent / 100))
            : 0;

        return [
            'method' => 'fixed_buffer',
            'buffer_percent' => $bufferPercent,
            'safety_stock' => $safetyStock,
            'history_days' => 0,
            'effective_qty' => $quantityObserved !== null
                ? max(0, $quantityObserved - $safetyStock)
                : null,
        ];
    }

    private function computeSafetyStock(Product $product, ?int $quantityObserved): int
    {
        $windowDays = (int) config('inventory.demand_history_window_days', 30);
        $minDays = (int) config('inventory.min_history_days', 14);

        $history = $this->getDemandHistory($product->id, $windowDays);
        $daysWithData = $history->count();

        // Strategy 1: Statistical formula (Z × σ × √L)
        if ($daysWithData >= $minDays) {
            $zScore = (float) config('inventory.z_score', 1.65);
            $leadTime = (float) config('inventory.lead_time_days', 1.0);
            $dailyDemands = $history->pluck('net_demand')->all();
            $sigma = $this->standardDeviation($dailyDemands);

            return (int) ceil($zScore * $sigma * sqrt($leadTime));
        }

        // Strategy 2: Rule of 50% (insufficient history)
        if ($daysWithData > 0 && $quantityObserved !== null) {
            return (int) floor($quantityObserved * 0.50);
        }

        // Strategy 3: Fixed buffer (no history)
        if ($quantityObserved !== null) {
            $bufferPercent = (int) config('inventory.safety_buffer_percent', 20);

            return (int) ceil($quantityObserved * ($bufferPercent / 100));
        }

        return 0;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object{net_demand: int}>
     */
    private function getDemandHistory(int $productId, int $windowDays): \Illuminate\Support\Collection
    {
        return ProductDemandHistory::where('product_id', $productId)
            ->where('date', '>=', now()->subDays($windowDays)->toDateString())
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => (object) ['net_demand' => $row->netDemand()]);
    }

    /**
     * Calcula o desvio padrão de uma série numérica.
     */
    private function standardDeviation(array $values): float
    {
        $count = count($values);
        if ($count < 2) {
            return 0.0;
        }

        $mean = array_sum($values) / $count;
        $variance = array_sum(array_map(
            fn ($v) => ($v - $mean) ** 2,
            $values,
        )) / ($count - 1); // sample std dev

        return sqrt($variance);
    }
}

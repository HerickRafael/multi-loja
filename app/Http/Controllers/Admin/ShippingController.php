<?php

namespace App\Http\Controllers\Admin;

use App\Models\ShippingQuote;
use App\Models\Supplier;
use App\Services\CircuitBreaker\CircuitBreaker;
use App\Services\Shipping\ShippingEngine;
use App\Services\Shipping\SupplierShippingComparator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShippingController extends Controller
{
    /**
     * Testar cotação de frete (admin debug tool).
     */
    public function testQuote(Request $request, ShippingEngine $engine, SupplierShippingComparator $comparator): JsonResponse
    {
        $validated = $request->validate([
            'zip_code' => 'required|string|size:8',
            'items'    => 'required|array|min:1',
            'items.*.weight_kg' => 'required|numeric|min:0.01',
            'items.*.price'     => 'required|numeric|min:0',
            'items.*.quantity'  => 'required|integer|min:1',
        ]);

        try {
            $result = $engine->quote($validated['zip_code'], $validated['items']);

            // Tentar comparação com fornecedor (se habilitado)
            $comparison = $comparator->compare(
                $result['quotes'],
                'litoral',
                $validated['zip_code'],
                $validated['items'],
            );

            return response()->json([
                'success'    => true,
                'provider'   => $result['provider'],
                'quotes'     => $result['quotes'],
                'comparison' => $comparison,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * Estatísticas de frete.
     */
    public function stats(): JsonResponse
    {
        $last24h = now()->subHours(24);

        $stats = [
            'total_quotes_24h' => ShippingQuote::where('created_at', '>=', $last24h)->count(),
            'success_rate'     => $this->calculateSuccessRate($last24h),
            'by_provider'      => ShippingQuote::where('created_at', '>=', $last24h)
                ->selectRaw('provider, COUNT(*) as total, AVG(response_time_ms) as avg_time_ms, SUM(CASE WHEN success THEN 1 ELSE 0 END) as successes')
                ->groupBy('provider')
                ->get(),
            'avg_prices'       => ShippingQuote::where('created_at', '>=', $last24h)
                ->where('success', true)
                ->selectRaw('service_name, AVG(price) as avg_price, AVG(delivery_days) as avg_days')
                ->groupBy('service_name')
                ->get(),
        ];

        return response()->json($stats);
    }

    /**
     * Toggle do shipping do fornecedor.
     */
    public function toggleSupplierShipping(Request $request, string $slug): JsonResponse
    {
        $supplier = Supplier::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $supplier->update(['shipping_enabled' => $validated['enabled']]);

        return response()->json([
            'supplier'         => $slug,
            'shipping_enabled' => $supplier->shipping_enabled,
        ]);
    }

    /**
     * Reset do circuit breaker de shipping.
     */
    public function resetCircuitBreaker(string $serviceKey, CircuitBreaker $circuitBreaker): JsonResponse
    {
        $circuitBreaker->reset($serviceKey);

        return response()->json([
            'service' => $serviceKey,
            'status'  => $circuitBreaker->getStatus($serviceKey),
        ]);
    }

    private function calculateSuccessRate(\DateTimeInterface $since): float
    {
        $total = ShippingQuote::where('created_at', '>=', $since)->count();

        if ($total === 0) {
            return 100.0;
        }

        $success = ShippingQuote::where('created_at', '>=', $since)->where('success', true)->count();

        return round(($success / $total) * 100, 2);
    }
}

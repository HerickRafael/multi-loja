<?php

namespace App\Http\Controllers\Admin;

use App\Models\CircuitBreakerState;
use App\Models\IntegrationLog;
use App\Models\ShippingQuote;
use App\Models\Supplier;
use App\Services\CircuitBreaker\CircuitBreaker;
use App\Services\Shipping\ShippingEngine;
use App\Services\Shipping\SupplierShippingComparator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AdminOperationsController extends Controller
{
    public function suppliers()
    {
        $suppliers = Supplier::query()
            ->withCount(['products', 'categories'])
            ->orderBy('name')
            ->get();

        $cbStates = CircuitBreakerState::query()
            ->where(function ($q) {
                $q->where('service_key', 'like', 'supplier:%')
                    ->orWhere('service_key', 'like', 'shipping:%');
            })
            ->orderBy('service_key')
            ->get();

        return view('admin/suppliers/index', [
            'suppliers' => $suppliers,
            'cbStates' => $cbStates,
        ]);
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'shipping_enabled' => ['nullable', 'boolean'],
            'shipping_compare_only' => ['nullable', 'boolean'],
        ]);

        $supplier->update([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'shipping_enabled' => (bool) ($data['shipping_enabled'] ?? false),
            'shipping_compare_only' => (bool) ($data['shipping_compare_only'] ?? false),
        ]);

        return back()->with('success', "Fornecedor {$supplier->name} atualizado.");
    }

    public function shipping()
    {
        $last24h = now()->subHours(24);

        $providers = ShippingQuote::query()
            ->where('created_at', '>=', $last24h)
            ->selectRaw('provider, COUNT(*) as total, SUM(CASE WHEN success THEN 1 ELSE 0 END) as success_count, AVG(response_time_ms) as avg_ms')
            ->groupBy('provider')
            ->orderByDesc('total')
            ->get();

        $services = ShippingQuote::query()
            ->where('created_at', '>=', $last24h)
            ->where('success', true)
            ->selectRaw('service_name, AVG(price) as avg_price, AVG(delivery_days) as avg_days, COUNT(*) as total')
            ->groupBy('service_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $recentQuotes = ShippingQuote::query()
            ->latest('created_at')
            ->limit(25)
            ->get();

        $shippingCb = CircuitBreakerState::query()
            ->where('service_key', 'like', 'shipping:%')
            ->orderBy('service_key')
            ->get();

        return view('admin/shipping/index', [
            'providers' => $providers,
            'services' => $services,
            'recentQuotes' => $recentQuotes,
            'shippingCb' => $shippingCb,
            'testResult' => session('shipping_test_result'),
        ]);
    }

    public function testShipping(Request $request, ShippingEngine $engine, SupplierShippingComparator $comparator): RedirectResponse
    {
        $validated = $request->validate([
            'zip_code' => ['required', 'string', 'regex:/^\\d{8}$/'],
            'weight_kg' => ['required', 'numeric', 'min:0.01'],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $items = [[
            'weight_kg' => (float) $validated['weight_kg'],
            'price' => (float) $validated['price'],
            'quantity' => (int) $validated['quantity'],
        ]];

        try {
            $result = $engine->quote($validated['zip_code'], $items);
            $comparison = $comparator->compare(
                $result['quotes'] ?? [],
                'litoral',
                $validated['zip_code'],
                $items,
            );

            return back()->with('shipping_test_result', [
                'ok' => true,
                'provider' => $result['provider'] ?? null,
                'quotes' => $result['quotes'] ?? [],
                'comparison' => $comparison,
            ]);
        } catch (\Throwable $e) {
            return back()->with('shipping_test_result', [
                'ok' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function resetCircuitBreaker(string $serviceKey, CircuitBreaker $circuitBreaker): RedirectResponse
    {
        $circuitBreaker->reset($serviceKey);

        return back()->with('success', "Circuit breaker {$serviceKey} resetado.");
    }

    public function logs(Request $request)
    {
        $query = IntegrationLog::query()->with('supplier')->latest('created_at');

        if ($type = $request->input('type')) {
            $query->where('integration_type', $type);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($supplier = $request->input('supplier')) {
            $query->whereHas('supplier', fn ($q) => $q->where('slug', $supplier));
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('url', 'ilike', "%{$search}%")
                    ->orWhere('action', 'ilike', "%{$search}%")
                    ->orWhere('error_message', 'ilike', "%{$search}%");
            });
        }

        $logs = $query->paginate(50)->withQueryString();

        $summary24h = IntegrationLog::query()
            ->where('created_at', '>=', now()->subHours(24))
            ->selectRaw('integration_type, status, COUNT(*) as total, AVG(response_time_ms) as avg_ms')
            ->groupBy('integration_type', 'status')
            ->get();

        return view('admin/logs/index', [
            'logs' => $logs,
            'summary24h' => $summary24h,
            'suppliers' => Supplier::query()->orderBy('name')->get(['slug', 'name']),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models\CircuitBreakerState;
use App\Models\IntegrationLog;
use App\Models\InventorySnapshot;
use App\Models\Product;
use App\Models\ScrapingJob;
use App\Models\Supplier;
use App\Services\Admin\DashboardDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardDataService $dashboardData,
    ) {}

    public function index(): JsonResponse
    {
        $suppliers = Supplier::withCount(['products', 'categories'])->get();

        $stats = [
            'suppliers'  => $suppliers->map(fn ($s) => [
                'slug'              => $s->slug,
                'name'              => $s->name,
                'enabled'           => $s->enabled,
                'shipping_enabled'  => $s->shipping_enabled,
                'products_count'    => $s->products_count,
                'categories_count'  => $s->categories_count,
            ]),
            'scraping' => [
                'pending'    => ScrapingJob::where('status', 'pending')->count(),
                'processing' => ScrapingJob::where('status', 'processing')->count(),
                'done'       => ScrapingJob::where('status', 'done')->count(),
                'failed'     => ScrapingJob::where('status', 'failed')->count(),
            ],
            'inventory' => [
                'high_confidence'   => InventorySnapshot::where('confidence', 'high')->where('available', true)->count(),
                'medium_confidence' => InventorySnapshot::where('confidence', 'medium')->where('available', true)->count(),
                'low_confidence'    => InventorySnapshot::where('confidence', 'low')->count(),
                'unavailable'       => InventorySnapshot::where('available', false)->count(),
            ],
            'circuit_breakers' => CircuitBreakerState::all()->map(fn ($cb) => [
                'service'       => $cb->service_key,
                'state'         => $cb->state->value,
                'failure_count' => $cb->failure_count,
                'last_failure'  => $cb->last_failure_at?->toIso8601String(),
            ]),
            'recent_errors' => IntegrationLog::where('status', 'failure')
                ->latest()
                ->take(10)
                ->get(['integration_type', 'action', 'error_message', 'created_at']),
        ];

        return response()->json($stats);
    }

    /**
     * Endpoint leve para polling do dashboard (a cada 30s).
     */
    public function live(): JsonResponse
    {
        return response()->json($this->dashboardData->getLiveData());
    }
}

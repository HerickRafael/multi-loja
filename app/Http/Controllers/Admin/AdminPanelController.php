<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Customer;
use App\Models\IntegrationLog;
use App\Models\InventorySnapshot;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingQuote;
use App\Models\StockAlert;
use App\Models\Supplier;
use App\Services\Admin\DashboardDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class AdminPanelController extends Controller
{
    public function __construct(
        private readonly DashboardDataService $dashboardData,
    ) {}

    public function index()
    {
        $last24h = now()->subHours(24);

        $totalOrders = Order::count();
        $totalRevenue = (float) Order::where('status', Order::STATUS_PAID)->sum('total_amount');
        $paidOrders = Order::where('status', Order::STATUS_PAID)->count();
        $avgTicket = $paidOrders > 0 ? $totalRevenue / $paidOrders : 0;

        $totalProducts = Product::where('active', true)->count();
        $inStockProducts = Product::where('active', true)
            ->whereHas('latestInventory', fn ($q) => $q->where('available', true))
            ->count();

        return view('admin.dashboard', [
            'overview' => [
                'total_orders'   => $totalOrders,
                'total_revenue'  => $totalRevenue,
                'paid_orders'    => $paidOrders,
                'avg_ticket'     => $avgTicket,
                'total_products' => $totalProducts,
                'in_stock'       => $inStockProducts,
                'out_of_stock'   => $totalProducts - $inStockProducts,
                'categories'     => Category::count(),
                'customers'      => Customer::count(),
                'carts_open'     => Cart::where('status', 'active')->count(),
                'pending_orders' => Order::where('status', Order::STATUS_AWAITING_PAYMENT)->count(),
            ],
            'recentOrders' => Order::query()
                ->with(['payments', 'items'])
                ->latest('created_at')
                ->take(10)
                ->get(),
            'recentPayments' => Payment::query()
                ->with('order')
                ->latest('created_at')
                ->take(10)
                ->get(),
            'shippingSummary' => $this->getShippingSummary($last24h),
            'suppliers' => Supplier::query()->withCount(['products', 'categories'])->get(),
            'recentFailures' => IntegrationLog::query()
                ->where('status', 'failure')
                ->latest('created_at')
                ->take(8)
                ->get(),
            'stockAlerts' => StockAlert::unresolved()
                ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
                ->take(5)
                ->get(),
            'crawlProgress' => $this->getCrawlProgress(),

            // ── New dashboard modules data ──
            'scrapingHealth'   => $this->dashboardData->getScrapingHealth(),
            'circuitBreakers'  => $this->dashboardData->getCircuitBreakerStatus(),
            'jitMetrics'       => $this->dashboardData->getJitMetrics(),
            'proxyHealth'      => $this->dashboardData->getProxyHealth(),
            'inventorySummary' => $this->dashboardData->getInventorySummary(),
            'safetyStockTable' => $this->dashboardData->getSafetyStockTable(50),
            'activeAlerts'     => $this->dashboardData->getActiveAlerts(),
            'priceChanges'     => $this->dashboardData->getPriceChanges(10),
            'priceHistory'     => $this->dashboardData->getPriceHistoryForChart(5),
            'demandVsStock'    => $this->dashboardData->getHighDemandLowStock(10),
            'ecommerceKpis'    => $this->dashboardData->getEcommerceKpis(),
            'cartAbandonment'  => $this->dashboardData->getCartAbandonment(),
            'demandTrends'     => $this->dashboardData->getDemandTrends(30),
        ]);
    }

    public function live(): JsonResponse
    {
        return response()->json($this->dashboardData->getLiveData());
    }

    private function getShippingSummary($since): array
    {
        $total = ShippingQuote::where('created_at', '>=', $since)->count();
        $success = ShippingQuote::where('created_at', '>=', $since)->where('success', true)->count();

        $providers = ShippingQuote::where('created_at', '>=', $since)
            ->selectRaw('provider, COUNT(*) as total, SUM(CASE WHEN success THEN 1 ELSE 0 END) as successes')
            ->groupBy('provider')
            ->get()
            ->map(fn ($p) => [
                'provider'  => $p->provider,
                'total'     => $p->total,
                'successes' => $p->successes,
                'rate'      => $p->total > 0 ? round($p->successes / $p->total * 100) : 0,
            ]);

        return [
            'quotes_total' => $total,
            'quotes_success' => $success,
            'success_rate' => $total > 0 ? round($success / $total * 100) : 0,
            'providers' => $providers,
        ];
    }

    private function getCrawlProgress(): array
    {
        try {
            $rows = DB::select("SELECT status, count(*) as c FROM scraping_jobs GROUP BY status");
            $result = [];
            $total = 0;
            foreach ($rows as $row) {
                $result[$row->status] = (int) $row->c;
                $total += (int) $row->c;
            }
            $result['total'] = $total;
            $result['percent'] = $total > 0 ? round(($result['done'] ?? 0) / $total * 100) : 0;
            return $result;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
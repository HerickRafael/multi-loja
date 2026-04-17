<?php

namespace App\Http\Controllers\Admin;

use App\Models\InventorySnapshot;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\StockSyncLog;
use App\Services\Inventory\StockManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class AdminInventoryController extends Controller
{
    public function index(Request $request)
    {
        $stockManager = app(StockManager::class);
        $stats = $stockManager->getStats();

        $filter = $request->input('filter', 'all');
        $search = $request->input('search');

        $query = Product::with(['latestInventory', 'latestPrice', 'category', 'supplier'])
            ->where('active', true);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('supplier_code', 'ilike', "%{$search}%")
                  ->orWhere('brand', 'ilike', "%{$search}%");
            });
        }

        switch ($filter) {
            case 'in_stock':
                $query->whereHas('latestInventory', fn ($q) => $q->where('available', true));
                break;
            case 'out_of_stock':
                $query->whereHas('latestInventory', fn ($q) => $q->where('available', false));
                break;
            case 'low_stock':
                $query->whereHas('latestInventory', fn ($q) =>
                    $q->where('available', true)->where('quantity_observed', '<=', 3));
                break;
            case 'never_synced':
                $query->whereDoesntHave('inventorySnapshots');
                break;
        }

        $products = $query->orderBy('name')->paginate(50)->withQueryString();

        $alerts = StockAlert::with('product')
            ->unresolved()
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        $recentSyncs = StockSyncLog::with('product')
            ->orderByDesc('created_at')
            ->take(15)
            ->get();

        return view('admin.inventory', compact('stats', 'products', 'alerts', 'recentSyncs', 'filter', 'search'));
    }

    /**
     * Sync stock for given product IDs (AJAX).
     */
    public function syncStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_ids'   => 'required|array|min:1|max:50',
            'product_ids.*' => 'integer|exists:products,id',
        ]);

        $stockManager = app(StockManager::class);
        $stats = $stockManager->syncBatch($validated['product_ids'], 'admin_manual', 300);

        return response()->json(['success' => true, 'stats' => $stats]);
    }

    /**
     * Get variant-level stock detail for a product (AJAX).
     */
    public function productDetail(Product $product): JsonResponse
    {
        $product->load(['latestInventory', 'latestPrice', 'category']);

        $lastSync = StockSyncLog::where('product_id', $product->id)
            ->orderByDesc('created_at')
            ->first();

        $stockHistory = StockSyncLog::where('product_id', $product->id)
            ->where('success', true)
            ->orderByDesc('created_at')
            ->take(20)
            ->get()
            ->map(fn ($log) => [
                'date'       => $log->created_at->format('d/m H:i'),
                'quantity'   => $log->quantity_after,
                'confidence' => $log->confidence_after,
                'available'  => $log->available_after,
                'variants'   => $log->variants_data,
                'source'     => $log->source,
                'response_ms' => $log->response_time_ms,
            ]);

        $alerts = StockAlert::where('product_id', $product->id)
            ->orderByDesc('created_at')
            ->take(10)
            ->get();

        $variants = $lastSync?->variants_data ?? [];

        return response()->json([
            'product'  => [
                'id'       => $product->id,
                'name'     => $product->name,
                'code'     => $product->supplier_code,
                'brand'    => $product->brand,
                'category' => $product->category?->name,
                'image'    => is_array($product->images) ? ($product->images[0] ?? null) : null,
                'url'      => $product->url,
            ],
            'inventory' => $product->latestInventory ? [
                'available'  => $product->latestInventory->available,
                'quantity'   => $product->latestInventory->quantity_observed,
                'confidence' => $product->latestInventory->confidence instanceof \App\Enums\StockConfidence
                    ? $product->latestInventory->confidence->value
                    : ($product->latestInventory->confidence ?? 'low'),
                'updated_at' => $product->latestInventory->created_at->format('d/m/Y H:i'),
                'source'     => $product->latestInventory->source,
            ] : null,
            'variants'  => $variants,
            'history'   => $stockHistory,
            'alerts'    => $alerts,
            'last_sync' => $lastSync ? [
                'success'     => $lastSync->success,
                'response_ms' => $lastSync->response_time_ms,
                'error'       => $lastSync->error_message,
                'date'        => $lastSync->created_at->format('d/m/Y H:i:s'),
            ] : null,
        ]);
    }

    /**
     * Resolve a stock alert (AJAX).
     */
    public function resolveAlert(StockAlert $alert): JsonResponse
    {
        $alert->resolve();
        return response()->json(['success' => true]);
    }

    /**
     * Resolve all alerts (AJAX).
     */
    public function resolveAllAlerts(): JsonResponse
    {
        StockAlert::unresolved()->update(['resolved' => true, 'resolved_at' => now()]);
        return response()->json(['success' => true]);
    }
}

<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\ShippingController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Payments\MercadoPagoWebhookController;
use App\Http\Controllers\Storefront\StockNotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Multiloja Admin
|--------------------------------------------------------------------------
|
| Prefixo: /api/admin
| Middleware: auth + admin (sessão web)
|
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/live', [DashboardController::class, 'live']);

    // Fornecedores
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::get('/suppliers/{slug}', [SupplierController::class, 'show']);
    Route::patch('/suppliers/{slug}', [SupplierController::class, 'update']);
    Route::get('/suppliers/{slug}/health', [SupplierController::class, 'healthCheck']);

    // Frete
    Route::post('/shipping/test-quote', [ShippingController::class, 'testQuote']);
    Route::get('/shipping/stats', [ShippingController::class, 'stats']);
    Route::patch('/shipping/supplier/{slug}/toggle', [ShippingController::class, 'toggleSupplierShipping']);
    Route::post('/shipping/circuit-breaker/{serviceKey}/reset', [ShippingController::class, 'resetCircuitBreaker']);

    // Logs
    Route::get('/logs', [LogController::class, 'index']);
    Route::get('/logs/summary', [LogController::class, 'summary']);
});

Route::post('/payments/mercado-pago/webhook', MercadoPagoWebhookController::class)
    ->middleware('throttle:30,1');

// Storefront — Avise-me (back-in-stock)
Route::post('/produto/{product}/avise-me', [StockNotificationController::class, 'subscribe'])
    ->middleware('throttle:12,1');

// Storefront — Product variations
Route::get('/produto/{product}/variacoes', function (\App\Models\Product $product) {
    $product->load('activeVariations');
    return response()->json(
        $product->activeVariations->map(fn ($v) => [
            'id'         => $v->id,
            'name'       => $v->name,
            'sku'        => $v->sku,
            'attributes' => $v->attributes,
            'image_url'  => $v->image_url,
            'can_sell'   => $v->canSell(),
            'stock'      => $v->effectiveStock(),
            'prices'     => $v->resolvedPrices(),
        ])
    );
});

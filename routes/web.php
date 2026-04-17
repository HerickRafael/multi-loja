<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminInventoryController;
use App\Http\Controllers\Admin\AdminOperationsController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPanelController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminStoreCategoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('storefront.home');
Route::get('/produtos', [StorefrontController::class, 'index'])->name('storefront.products.index');
Route::get('/produto/{product}/{slug?}', [StorefrontController::class, 'show'])
    ->whereNumber('product')
    ->name('storefront.products.show');

Route::get('/carrinho', [CartController::class, 'show'])->name('storefront.cart.show');
Route::post('/carrinho/itens/{product}', [CartController::class, 'store'])
    ->whereNumber('product')
    ->name('storefront.cart.items.store');
Route::patch('/carrinho', [CartController::class, 'update'])->name('storefront.cart.update');
Route::patch('/carrinho/itens/{cartItem}', [CartController::class, 'updateItem'])
    ->whereNumber('cartItem')
    ->name('storefront.cart.items.update');
Route::delete('/carrinho/itens/{cartItem}', [CartController::class, 'destroy'])
    ->whereNumber('cartItem')
    ->name('storefront.cart.items.destroy');
Route::post('/carrinho/frete', [CartController::class, 'quoteShipping'])->name('storefront.cart.quote');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('storefront.checkout.show');
Route::post('/checkout/frete', [CheckoutController::class, 'quote'])->name('storefront.checkout.quote');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('storefront.checkout.store');

Route::get('/pedido/{order:uuid}', [OrderController::class, 'show'])->name('storefront.orders.show');

// ─── Auth ────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login']);
    Route::get('/criar-conta', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/criar-conta', [AuthController::class, 'register']);
    Route::get('/esqueci-senha', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/esqueci-senha', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'resetPassword'])->name('password.update');
});
Route::post('/sair', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ─── Minha Conta (customer) ──────────────────────────────────
Route::middleware('auth')->prefix('minha-conta')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('account.index');
    Route::get('/pedidos', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/pedidos/{uuid}', [AccountController::class, 'orderShow'])->name('account.orders.show');
    Route::get('/perfil', [AccountController::class, 'profile'])->name('account.profile');
    Route::patch('/perfil', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::patch('/perfil/senha', [AccountController::class, 'updatePassword'])->name('account.password.update');
});

// ─── Admin (requires admin flag) ─────────────────────────────
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminPanelController::class, 'index'])->name('admin.dashboard');
    Route::get('/dashboard/live', [AdminPanelController::class, 'live'])->name('admin.dashboard.live');

    // Products CRUD
    Route::get('/produtos', [AdminProductController::class, 'index'])->name('admin.products.index');
    Route::get('/produtos/criar', [AdminProductController::class, 'create'])->name('admin.products.create');
    Route::post('/produtos', [AdminProductController::class, 'store'])->name('admin.products.store');
    Route::get('/produtos/{product}/editar', [AdminProductController::class, 'edit'])->name('admin.products.edit');
    Route::put('/produtos/{product}', [AdminProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/produtos/{product}', [AdminProductController::class, 'destroy'])->name('admin.products.destroy');
    Route::patch('/produtos/{product}/toggle', [AdminProductController::class, 'toggleActive'])->name('admin.products.toggle');

    // Product images
    Route::post('/produtos/{product}/imagens', [AdminProductController::class, 'uploadImages'])->name('admin.products.images.upload');
    Route::delete('/produtos/{product}/imagens/{image}', [AdminProductController::class, 'deleteImage'])->name('admin.products.images.delete');
    Route::post('/produtos/{product}/imagens/reorder', [AdminProductController::class, 'reorderImages'])->name('admin.products.images.reorder');

    // Product variations
    Route::post('/produtos/{product}/variacoes', [AdminProductController::class, 'storeVariation'])->name('admin.products.variations.store');
    Route::put('/produtos/{product}/variacoes/{variation}', [AdminProductController::class, 'updateVariation'])->name('admin.products.variations.update');
    Route::delete('/produtos/{product}/variacoes/{variation}', [AdminProductController::class, 'destroyVariation'])->name('admin.products.variations.destroy');

    // Store Categories
    Route::get('/categorias-loja', [AdminStoreCategoryController::class, 'index'])->name('admin.store-categories.index');
    Route::get('/categorias-loja/criar', [AdminStoreCategoryController::class, 'create'])->name('admin.store-categories.create');
    Route::post('/categorias-loja', [AdminStoreCategoryController::class, 'store'])->name('admin.store-categories.store');
    Route::get('/categorias-loja/{storeCategory}/editar', [AdminStoreCategoryController::class, 'edit'])->name('admin.store-categories.edit');
    Route::put('/categorias-loja/{storeCategory}', [AdminStoreCategoryController::class, 'update'])->name('admin.store-categories.update');
    Route::delete('/categorias-loja/{storeCategory}', [AdminStoreCategoryController::class, 'destroy'])->name('admin.store-categories.destroy');
    Route::patch('/categorias-loja/{storeCategory}/toggle', [AdminStoreCategoryController::class, 'toggleActive'])->name('admin.store-categories.toggle');

    // Orders
    Route::get('/pedidos', [AdminOrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/pedidos/{order:uuid}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
    Route::patch('/pedidos/{order:uuid}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.update-status');

    // Inventory
    Route::get('/estoque', [AdminInventoryController::class, 'index'])->name('admin.inventory.index');
    Route::post('/estoque/sync', [AdminInventoryController::class, 'syncStock'])->name('admin.inventory.sync');
    Route::get('/estoque/produto/{product}', [AdminInventoryController::class, 'productDetail'])->name('admin.inventory.product');
    Route::post('/estoque/alertas/{alert}/resolver', [AdminInventoryController::class, 'resolveAlert'])->name('admin.inventory.resolve-alert');
    Route::post('/estoque/alertas/resolver-todos', [AdminInventoryController::class, 'resolveAllAlerts'])->name('admin.inventory.resolve-all');

    // Settings
    Route::get('/configuracoes', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
    Route::patch('/configuracoes', [AdminSettingsController::class, 'update'])->name('admin.settings.update');

    // Operations
    Route::get('/fornecedores', [AdminOperationsController::class, 'suppliers'])->name('admin.suppliers.index');
    Route::patch('/fornecedores/{supplier}', [AdminOperationsController::class, 'updateSupplier'])->name('admin.suppliers.update');

    Route::get('/frete', [AdminOperationsController::class, 'shipping'])->name('admin.shipping.index');
    Route::post('/frete/teste', [AdminOperationsController::class, 'testShipping'])->name('admin.shipping.test');
    Route::post('/frete/circuit-breaker/{serviceKey}/reset', [AdminOperationsController::class, 'resetCircuitBreaker'])->name('admin.shipping.cb.reset');

    Route::get('/logs', [AdminOperationsController::class, 'logs'])->name('admin.logs.index');
});

Route::get('/status', function () {
    return response()->json([
        'name'    => 'Multiloja',
        'version' => '1.0.0',
        'status'  => 'running',
    ]);
})->name('status');

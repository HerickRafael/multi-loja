<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use App\Services\Checkout\CartService;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use RuntimeException;

class CartController extends Controller
{
    public function show(CartService $cartService)
    {
        $cart = $cartService->currentCart();

        return view('storefront.cart', [
            'cart' => $cart,
            'pricingSummary' => $cartService->pricingSummary($cart),
        ]);
    }

    public function quoteShipping(Request $request, CartService $cartService, CheckoutService $checkoutService): JsonResponse
    {
        $validated = $request->validate([
            'zip_code' => 'required|string|regex:/^\d{5}-?\d{3}$/',
        ]);

        $cart = $cartService->currentCart();

        if ($cart->items->isEmpty()) {
            return response()->json(['error' => 'Carrinho vazio.'], 422);
        }

        try {
            $quote = $checkoutService->quoteCart($cart, $validated['zip_code']);

            return response()->json([
                'success' => true,
                'quotes'  => $quote['quotes'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => 'Não foi possível calcular o frete. Tente novamente.',
            ], 503);
        }
    }

    public function store(Request $request, Product $product, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:20',
            'variant_preference' => 'nullable|string|max:80',
            'variation_id' => 'nullable|integer|exists:product_variations,id',
        ]);

        try {
            $cartService->add(
                $product,
                $validated['quantity'],
                $validated['variant_preference'] ?? null,
                isset($validated['variation_id']) ? (int) $validated['variation_id'] : null,
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors([
                'cart' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('storefront.cart.show')
            ->with('success', 'Produto adicionado ao carrinho.');
    }

    public function update(Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.quantity' => 'required|integer|min:0|max:20',
            'items.*.variant_preference' => 'nullable|string|max:80',
        ]);

        $cart = $cartService->currentCart();
        $itemsById = $cart->items->keyBy('id');

        try {
            foreach ($validated['items'] as $itemId => $itemPayload) {
                $item = $itemsById->get((int) $itemId);

                if (! $item instanceof CartItem) {
                    continue;
                }

                $cartService->updateItem(
                    $item,
                    (int) $itemPayload['quantity'],
                    $itemPayload['variant_preference'] ?? null,
                );
            }
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cart' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('storefront.cart.show')
            ->with('success', 'Carrinho atualizado.');
    }

    /**
     * Per-item quantity update (individual PATCH from cart page).
     */
    public function updateItem(int $cartItem, Request $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:0|max:20',
        ]);

        $item = $cartService->currentCart()->items()->findOrFail($cartItem);

        try {
            $cartService->updateItem(
                $item,
                (int) $validated['quantity'],
                $item->variant_preference,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cart' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('storefront.cart.show')
            ->with('success', 'Carrinho atualizado.');
    }

    public function destroy(int $cartItem, CartService $cartService): RedirectResponse
    {
        $item = $cartService->currentCart()->items()->findOrFail($cartItem);

        try {
            $cartService->removeItem($item);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'cart' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('storefront.cart.show')
            ->with('success', 'Item removido do carrinho.');
    }
}
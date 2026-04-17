<?php

namespace App\Http\Controllers;

use App\Services\Checkout\CartService;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(CartService $cartService)
    {
        $cart = $cartService->currentCart();

        if ($cart->items->isEmpty()) {
            return redirect()->route('storefront.products.index');
        }

        $quoteState = session('checkout.quote');
        if (is_array($quoteState) && ($quoteState['cart_signature'] ?? null) !== $cartService->cartSignature($cart)) {
            session()->forget('checkout.quote');
            $quoteState = null;
        }

        return view('storefront.checkout', [
            'cart' => $cart,
            'form' => session('checkout.form', []),
            'quoteState' => $quoteState,
            'quoteError' => session('checkout.quote_error'),
        ]);
    }

    public function quote(Request $request, CartService $cartService, CheckoutService $checkoutService): RedirectResponse
    {
        $cart = $cartService->currentCart();

        if ($cart->items->isEmpty()) {
            return redirect()->route('storefront.products.index');
        }

        $this->normalizeLegacyPayload($request);

        $validated = $request->validate([
            'name' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:160',
            'phone' => 'nullable|string|max:32',
            'document' => 'nullable|string|max:32',
            'zip_code' => 'required|string|regex:/^\d{5}-?\d{3}$/',
            'street' => 'nullable|string|max:180',
            'number' => 'nullable|string|max:40',
            'complement' => 'nullable|string|max:120',
            'neighborhood' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'state' => 'nullable|string|size:2',
            'reference' => 'nullable|string|max:160',
            'notes' => 'nullable|string|max:1200',
        ]);

        session()->put('checkout.form', $validated);

        try {
            $quoteState = $checkoutService->quoteCart($cart, $validated['zip_code']);
            $quoteState['cart_signature'] = $cartService->cartSignature($cart);

            session()->put('checkout.quote', $quoteState);
            session()->forget('checkout.quote_error');
        } catch (RuntimeException $exception) {
            session()->forget('checkout.quote');
            session()->flash('checkout.quote_error', $exception->getMessage());
        } catch (\Throwable $exception) {
            session()->forget('checkout.quote');
            session()->flash('checkout.quote_error', 'Nao foi possivel calcular o frete agora. Tente novamente em instantes.');
        }

        return redirect()->route('storefront.checkout.show');
    }

    public function store(Request $request, CartService $cartService, CheckoutService $checkoutService): RedirectResponse
    {
        $cart = $cartService->currentCart();
        $quoteState = session('checkout.quote');

        if ($cart->items->isEmpty()) {
            return redirect()->route('storefront.products.index');
        }

        if (! is_array($quoteState) || ($quoteState['cart_signature'] ?? null) !== $cartService->cartSignature($cart)) {
            return redirect()
                ->route('storefront.checkout.show')
                ->withErrors(['checkout' => 'Recalcule o frete antes de finalizar o pedido.']);
        }

        $this->normalizeLegacyPayload($request);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|max:32',
            'document' => 'required|string|max:32',
            'zip_code' => 'required|string|regex:/^\d{5}-?\d{3}$/',
            'street' => 'required|string|max:180',
            'number' => 'required|string|max:40',
            'complement' => 'nullable|string|max:120',
            'neighborhood' => 'nullable|string|max:120',
            'city' => 'required|string|max:120',
            'state' => 'required|string|size:2',
            'reference' => 'nullable|string|max:160',
            'notes' => 'nullable|string|max:1200',
            'selected_shipping_key' => 'required|string',
        ]);

        session()->put('checkout.form', $validated);

        try {
            $order = $checkoutService->placeOrder($cart, $validated, $quoteState);
            session()->put('checkout.last_order_uuid', (string) $order->uuid);
            session()->put('checkout.last_order_email', mb_strtolower((string) $order->customer_email));
            $cartService->releaseConvertedCart();
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('storefront.checkout.show')
                ->withErrors(['checkout' => $exception->getMessage()]);
        }

        return redirect()
            ->route('storefront.orders.show', $order)
            ->with('success', 'Pedido criado com sucesso.');
    }

    private function normalizeLegacyPayload(Request $request): void
    {
        $request->merge([
            'name' => $request->input('name', $request->input('customer_name')),
            'email' => $request->input('email', $request->input('customer_email')),
            'phone' => $request->input('phone', $request->input('customer_phone')),
            'document' => $request->input('document', $request->input('customer_cpf')),
            'zip_code' => $request->input('zip_code', $request->input('zipcode')),
        ]);
    }
}
<?php

namespace App\Services\Checkout;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Payments\MercadoPagoGateway;
use App\Services\Pricing\PriceResolver;
use App\Services\Shipping\ShippingEngine;
use App\Services\Shipping\SupplierShippingComparator;
use App\Services\Supplier\Litoral\LitoralStockService;
use App\Services\CircuitBreaker\CircuitBreaker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public function __construct(
        private readonly ShippingEngine $shippingEngine,
        private readonly SupplierShippingComparator $supplierShippingComparator,
        private readonly MercadoPagoGateway $mercadoPagoGateway,
    ) {}

    public function quoteCart(Cart $cart, string $zipCode): array
    {
        if ($cart->items->isEmpty()) {
            throw new RuntimeException('Seu carrinho esta vazio.');
        }

        $zipCode = preg_replace('/\D/', '', $zipCode) ?: '';
        $items = $this->shippingItems($cart);
        $internal = $this->shippingEngine->quote($zipCode, $items);

        return [
            'zip_code' => $zipCode,
            'quoted_at' => now()->toIso8601String(),
            'provider' => $internal['provider'],
            'quotes' => collect($internal['quotes'])
                ->map(fn (array $quote) => [
                    'key' => $this->quoteKey($internal['provider'], $quote),
                    'provider' => $internal['provider'],
                    'service' => $quote['service'],
                    'price' => round((float) $quote['price'], 2),
                    'days' => (int) $quote['days'],
                    'is_free' => (bool) ($quote['is_free'] ?? false),
                ])
                ->sortBy('price')
                ->values()
                ->all(),
            'comparison' => $this->supplierShippingComparator->compare(
                $internal['quotes'],
                'litoral',
                $zipCode,
                $items,
            ),
        ];
    }

    public function placeOrder(Cart $cart, array $payload, array $quoteState): Order
    {
        if ($cart->items->isEmpty()) {
            throw new RuntimeException('Seu carrinho esta vazio.');
        }

        // Re-validate stock and price at checkout time (JIT)
        $jitResults = $this->revalidateCartItems($cart);

        $selectedQuote = collect($quoteState['quotes'] ?? [])->firstWhere('key', $payload['selected_shipping_key'] ?? null);

        if (! is_array($selectedQuote)) {
            throw new RuntimeException('Selecione um frete valido antes de finalizar.');
        }

        return DB::transaction(function () use ($cart, $payload, $quoteState, $selectedQuote) {
            $customer = $this->resolveCustomer($payload);

            $address = Address::create([
                'customer_id' => $customer?->id,
                'label' => 'Entrega',
                'recipient_name' => $payload['name'],
                'phone' => $payload['phone'] ?? null,
                'zip_code' => preg_replace('/\D/', '', $payload['zip_code']),
                'street' => $payload['street'],
                'number' => $payload['number'],
                'complement' => $payload['complement'] ?? null,
                'neighborhood' => $payload['neighborhood'] ?? null,
                'city' => $payload['city'],
                'state' => strtoupper($payload['state']),
                'reference' => $payload['reference'] ?? null,
            ]);

            $order = Order::create([
                'uuid' => (string) Str::uuid(),
                'customer_id' => $customer?->id,
                'cart_id' => $cart->id,
                'shipping_address_id' => $address->id,
                'billing_address_id' => $address->id,
                'status' => Order::STATUS_AWAITING_PAYMENT,
                'customer_name' => $payload['name'],
                'customer_email' => $payload['email'] ?? null,
                'customer_phone' => $payload['phone'] ?? null,
                'currency' => 'BRL',
                'subtotal_amount' => $cart->subtotal(),
                'shipping_amount' => $selectedQuote['price'],
                'total_amount' => round($cart->subtotal() + (float) $selectedQuote['price'], 2),
                'shipping_provider' => $selectedQuote['provider'],
                'shipping_service' => $selectedQuote['service'],
                'shipping_payload' => [
                    'selected_quote' => $selectedQuote,
                    'quote_state' => $quoteState,
                ],
                'notes' => $payload['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($cart->items as $item) {
                $jit = $jitResults[$item->product_id] ?? null;

                $order->items()->create([
                    'product_id' => $item->product_id,
                    'variation_id' => $item->variation_id,
                    'product_name' => $item->product_name,
                    'product_slug' => $item->product_slug,
                    'image_url' => $item->image_url,
                    'supplier_code' => $item->supplier_code,
                    'variant_preference' => $item->variant_preference,
                    'variation_name' => $item->variation_name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                    'meta' => $item->meta,
                    'jit_verified_at' => $jit['verified_at'] ?? null,
                    'jit_source' => $jit['source'] ?? null,
                ]);
            }

            $order->events()->create([
                'type' => 'checkout',
                'title' => 'Pedido criado no checkout local',
                'description' => 'O pedido foi criado com endereco, itens e frete selecionado.',
                'context' => [
                    'shipping_service' => $selectedQuote['service'],
                    'shipping_price' => $selectedQuote['price'],
                    'jit_verification' => collect($jitResults)->map(fn ($jit) => [
                        'source' => $jit['source'],
                        'verified_at' => $jit['verified_at']->toIso8601String(),
                    ])->all(),
                ],
            ]);

            $payment = $this->mercadoPagoGateway->createCheckout($order->load('items'));

            $order->events()->create([
                'type' => 'payment',
                'title' => 'Checkout de pagamento preparado',
                'description' => $payment->checkout_url
                    ? 'Foi gerado um link de pagamento do Mercado Pago para este pedido.'
                    : 'O pedido entrou em espera por configuracao ou falha de integracao do gateway.',
                'context' => [
                    'payment_status' => $payment->status,
                    'checkout_url' => $payment->checkout_url,
                ],
            ]);

            $cart->update([
                'status' => 'converted',
                'converted_at' => now(),
                'customer_id' => $customer?->id,
            ]);

            return $order->fresh(['items', 'payments', 'shippingAddress', 'events']);
        });
    }

    private function resolveCustomer(array $payload): ?Customer
    {
        $email = trim((string) ($payload['email'] ?? ''));

        if ($email !== '') {
            return Customer::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $payload['name'],
                    'phone' => $payload['phone'] ?? null,
                    'document' => $payload['document'] ?? null,
                ],
            );
        }

        return Customer::create([
            'name' => $payload['name'],
            'phone' => $payload['phone'] ?? null,
            'document' => $payload['document'] ?? null,
        ]);
    }

    private function shippingItems(Cart $cart): array
    {
        return $cart->items->map(function ($item) {
            $product = Product::find($item->product_id);
            $supplierData = $this->resolveSupplierVariant(
                $product,
                $item->variation_id ? (int) $item->variation_id : null,
            );

            return [
                'price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'weight_kg' => (float) config('commerce.catalog.default_weight_kg', 0.3),
                'width_cm' => (int) config('commerce.catalog.default_width_cm', 16),
                'height_cm' => (int) config('commerce.catalog.default_height_cm', 4),
                'length_cm' => (int) config('commerce.catalog.default_length_cm', 24),
                'supplier_product_id' => $supplierData['product_id'],
                'supplier_option_id' => $supplierData['option_id'],
                'supplier_size_id' => $supplierData['size_id'],
            ];
        })->values()->all();
    }

    private function resolveSupplierVariant(?Product $product, ?int $variationId = null): array
    {
        $default = ['product_id' => null, 'option_id' => '', 'size_id' => '2'];

        if (! $product) {
            return $default;
        }

        $default['product_id'] = $this->inferSupplierProductId($product);

        $skuCandidates = [];

        if ($variationId) {
            $selectedVariation = ProductVariation::query()->find($variationId);
            if ($selectedVariation?->sku) {
                $skuCandidates[] = $selectedVariation->sku;
            }
        }

        $variations = is_array($product->variations) ? $product->variations : [];

        foreach ($variations as $variation) {
            if (is_string($variation) && trim($variation) !== '') {
                $skuCandidates[] = trim($variation);
                continue;
            }

            if (! is_array($variation)) {
                continue;
            }

            if (! empty($variation['product_id']) || ! empty($variation['option_id']) || ! empty($variation['size_id'])) {
                return [
                    'product_id' => (string) ($variation['product_id'] ?? $default['product_id']),
                    'option_id' => (string) ($variation['option_id'] ?? ''),
                    'size_id' => (string) ($variation['size_id'] ?? '2'),
                ];
            }

            if (! empty($variation['sku']) && is_string($variation['sku'])) {
                $skuCandidates[] = trim($variation['sku']);
            }
        }

        foreach ($skuCandidates as $sku) {
            $parsed = $this->parseSupplierSku($sku, $default['product_id']);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return $default;
    }

    private function parseSupplierSku(string $sku, mixed $fallbackProductId): ?array
    {
        $sku = trim($sku);

        if (preg_match('/(\d+)-(\d+)-(\d+)$/', $sku, $matches)) {
            return [
                'product_id' => $matches[1],
                'option_id' => $matches[2],
                'size_id' => $matches[3],
            ];
        }

        $parts = array_values(array_filter(explode('-', $sku), fn (string $part) => $part !== ''));

        if (count($parts) >= 3) {
            return [
                'product_id' => $parts[0],
                'option_id' => $parts[1],
                'size_id' => $parts[2],
            ];
        }

        if (count($parts) === 2 && $fallbackProductId) {
            return [
                'product_id' => (string) $fallbackProductId,
                'option_id' => $parts[0],
                'size_id' => $parts[1],
            ];
        }

        return null;
    }

    private function inferSupplierProductId(Product $product): ?string
    {
        if (! empty($product->external_id)) {
            return (string) $product->external_id;
        }

        if (is_string($product->url) && preg_match('~/produto/(\d+)(?:-|/|$)~i', $product->url, $matches)) {
            return $matches[1];
        }

        if (is_string($product->supplier_code) && preg_match('/^\d+$/', $product->supplier_code)) {
            return $product->supplier_code;
        }

        return null;
    }

    private function quoteKey(string $provider, array $quote): string
    {
        return sha1(implode('|', [
            $provider,
            $quote['service'],
            number_format((float) $quote['price'], 2, '.', ''),
            (int) $quote['days'],
        ]));
    }

    private function revalidateCartItems(Cart $cart): array
    {
        $priceResolver = app(PriceResolver::class);
        $stockService = app(LitoralStockService::class);
        $circuitBreaker = app(CircuitBreaker::class);

        $jitResults = [];
        $maxFallbackAge = (int) config('inventory.jit_max_fallback_age_minutes', 120);

        foreach ($cart->items as $item) {
            $product = Product::with(['latestInventory', 'latestPrice'])->find($item->product_id);

            if (! $product || ! $product->active) {
                throw new RuntimeException("O produto \"{$item->product_name}\" não está mais disponível.");
            }

            // If the cart item references a specific variation, validate variation-level stock
            if ($item->variation_id) {
                $variation = ProductVariation::find($item->variation_id);
                if ($variation && ! $variation->canSell()) {
                    throw new RuntimeException("A variação \"{$item->variation_name}\" do produto \"{$item->product_name}\" está sem estoque.");
                }
            }

            // JIT stock verification via Circuit Breaker
            $fallbackSnapshot = $product->latestInventory;

            $cbResult = $circuitBreaker->execute(
                'stock:litoral',
                // Action: real-time fetch
                function () use ($stockService, $product) {
                    $snapshot = $stockService->syncProductInventory($product);
                    if ($snapshot) {
                        $product->setRelation('latestInventory', $snapshot);
                    }
                    return $snapshot;
                },
                // Fallback: use local snapshot if available and not too old
                function () use ($fallbackSnapshot, $product, $maxFallbackAge) {
                    if (! $fallbackSnapshot) {
                        return null;
                    }

                    $ageMinutes = $fallbackSnapshot->created_at->diffInMinutes(now());
                    if ($ageMinutes > $maxFallbackAge) {
                        throw new RuntimeException(
                            "O produto \"{$product->name}\" não pode ser verificado no momento "
                            . "(dados com {$ageMinutes} minutos). Tente novamente em instantes."
                        );
                    }

                    Log::warning('[Checkout] JIT fallback used', [
                        'product_id' => $product->id,
                        'snapshot_age_minutes' => $ageMinutes,
                    ]);

                    return $fallbackSnapshot;
                },
            );

            $jitResults[$item->product_id] = [
                'source' => $cbResult['source'],
                'verified_at' => now(),
            ];

            $inventory = $product->latestInventory;
            if ($inventory && ! $inventory->canSell()) {
                throw new RuntimeException("O produto \"{$item->product_name}\" está fora de estoque.");
            }

            $currentPrice = $priceResolver->unitPrice($product);
            if ($currentPrice <= 0) {
                throw new RuntimeException("O produto \"{$item->product_name}\" está com preço indisponível.");
            }

            // Update cart item price if supplier changed it
            if (abs($currentPrice - (float) $item->unit_price) > 0.01) {
                $item->update([
                    'unit_price' => $currentPrice,
                    'total_price' => round($currentPrice * $item->quantity, 2),
                ]);
            }
        }

        return $jitResults;
    }
}
<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Pricing\PriceResolver;
use App\Services\Supplier\Litoral\LitoralStockService;
use Illuminate\Support\Str;
use RuntimeException;

class CartService
{
    public function __construct(
        private readonly PriceResolver $priceResolver,
        private readonly LitoralStockService $stockService,
    ) {}
    public function currentCart(): Cart
    {
        $token = (string) session()->get($this->sessionKey(), '');

        if ($token !== '') {
            $cart = $this->queryByToken($token)->first();

            if ($cart instanceof Cart) {
                return $cart;
            }
        }

        $cart = Cart::create([
            'token' => (string) Str::uuid(),
            'status' => 'active',
            'expires_at' => now()->addHours((int) config('commerce.cart.abandon_after_hours', 72)),
        ]);

        session()->put($this->sessionKey(), $cart->token);

        return $this->queryByToken($cart->token)->firstOrFail();
    }

    public function add(Product $product, int $quantity = 1, ?string $variantPreference = null, ?int $variationId = null): Cart
    {
        $product->loadMissing(['latestPrice', 'latestInventory']);
        $variation = $variationId ? ProductVariation::find($variationId) : null;
        $this->assertPurchasable($product, $variation);

        $cart = $this->currentCart();
        $variantPreference = $this->normalizeVariantPreference($variantPreference);

        $matchQuery = $cart->items()
            ->where('product_id', $product->id);

        if ($variation) {
            $matchQuery->where('variation_id', $variation->id);
        } else {
            $matchQuery->whereNull('variation_id')
                ->where('variant_preference', $variantPreference);
        }

        $existingItem = $matchQuery->first();

        $targetQuantity = ($existingItem?->quantity ?? 0) + max(1, $quantity);
        $maxQuantity = $this->maxAllowedQuantity($product, $variation);

        if ($targetQuantity > $maxQuantity) {
            throw new RuntimeException("Quantidade maxima disponivel para este item: {$maxQuantity}.");
        }

        $payload = $this->snapshotPayload($product, $targetQuantity, $variantPreference, $variation);

        if ($existingItem instanceof CartItem) {
            $existingItem->update($payload);
        } else {
            $cart->items()->create($payload);
        }

        $cart->touch();
        $this->clearCheckoutState();

        return $this->currentCart();
    }

    public function updateItem(CartItem $item, int $quantity, ?string $variantPreference = null): Cart
    {
        $cart = $this->currentCart();

        if ((int) $item->cart_id !== (int) $cart->id) {
            throw new RuntimeException('Item de carrinho invalido para esta sessao.');
        }

        if ($quantity < 1) {
            $item->delete();
            $cart->touch();
            $this->clearCheckoutState();

            return $this->currentCart();
        }

        $product = $item->product;
        if ($product instanceof Product) {
            $product->loadMissing(['latestPrice', 'latestInventory']);
            $variation = $item->variation_id ? ProductVariation::find($item->variation_id) : null;
            $this->assertPurchasable($product, $variation);

            $maxQuantity = $this->maxAllowedQuantity($product, $variation);
            if ($quantity > $maxQuantity) {
                throw new RuntimeException("Quantidade maxima disponivel para este item: {$maxQuantity}.");
            }

            $item->update($this->snapshotPayload($product, $quantity, $this->normalizeVariantPreference($variantPreference), $variation));
        } else {
            $item->update([
                'quantity' => $quantity,
                'variant_preference' => $this->normalizeVariantPreference($variantPreference),
                'total_price' => round((float) $item->unit_price * $quantity, 2),
            ]);
        }

        $cart->touch();
        $this->clearCheckoutState();

        return $this->currentCart();
    }

    public function removeItem(CartItem $item): Cart
    {
        $cart = $this->currentCart();

        if ((int) $item->cart_id !== (int) $cart->id) {
            throw new RuntimeException('Item de carrinho invalido para esta sessao.');
        }

        $item->delete();
        $cart->touch();
        $this->clearCheckoutState();

        return $this->currentCart();
    }

    public function releaseConvertedCart(): void
    {
        session()->forget($this->sessionKey());
        $this->clearCheckoutState();
    }

    public function clearCheckoutState(): void
    {
        session()->forget([
            'checkout.form',
            'checkout.quote',
            'checkout.quote_error',
        ]);
    }

    public function cartSignature(Cart $cart): string
    {
        $itemsPayload = $cart->items
            ->sortBy('id')
            ->map(fn ($item) => implode(':', [
                $item->id,
                $item->product_id,
                $item->variation_id,
                $item->quantity,
                number_format((float) $item->unit_price, 2, '.', ''),
            ]))
            ->implode(',');

        $payload = implode('|', [
            $cart->id,
            $cart->token,
            $cart->updated_at?->timestamp,
            number_format($cart->subtotal(), 2, '.', ''),
            $itemsPayload,
        ]);

        $appKey = (string) config('app.key', '');

        if ($appKey === '') {
            return hash('sha256', $payload);
        }

        return hash_hmac('sha256', $payload, $appKey);
    }

    /**
     * Retorna resumo de preços para exibição no carrinho:
     * - subtotal_full: preço cheio (sem desconto PIX)
     * - subtotal_pix: preço no PIX
     * - pix_discount: desconto total no PIX
     */
    public function pricingSummary(Cart $cart): array
    {
        $subtotalPix = 0.0;
        $subtotalFull = 0.0;

        foreach ($cart->items as $item) {
            $product = $item->product;

            if (! $product instanceof Product) {
                $subtotalFull += (float) $item->total_price;
                continue;
            }

            $variation = $item->variation;

            // Preços resolvidos (variação quando disponível, senão produto base).
            $resolved = $variation instanceof ProductVariation
                ? $this->priceResolver->resolveForVariation($product, $variation)
                : $this->priceResolver->resolve($product);

            // Preços base do produto (sempre disponíveis, sem variação).
            $baseResolved = $this->priceResolver->resolve($product);

            // Total cheio: prioriza full resolvido (já considera variação).
            $unitFull = (float) ($resolved['full']
                ?? $resolved['card']
                ?? $baseResolved['full']
                ?? $baseResolved['card']
                ?? $resolved['pix']
                ?? $item->unit_price
                ?? 0.0);

            // Total PIX: usa pix resolvido; se variação não tem pix, cai para pix base do produto.
            $unitPix = (float) ($resolved['pix']
                ?? $baseResolved['pix']
                ?? $resolved['full']
                ?? $resolved['card']
                ?? $item->unit_price
                ?? 0.0);

            $subtotalFull += round($unitFull * (int) $item->quantity, 2);
            $subtotalPix += round($unitPix * (int) $item->quantity, 2);
        }

        $subtotalFull = round($subtotalFull, 2);
        $subtotalPix = round($subtotalPix, 2);
        $pixDiscount = round(max(0, $subtotalFull - $subtotalPix), 2);

        return [
            'subtotal_full' => $subtotalFull,
            'subtotal_pix' => $subtotalPix,
            'pix_discount' => $pixDiscount,
        ];
    }

    private function queryByToken(string $token)
    {
        return Cart::query()
            ->with(['items.product.latestPrice', 'items.product.latestInventory', 'items.variation'])
            ->where('token', $token)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    private function sessionKey(): string
    {
        return (string) config('commerce.cart.session_key', 'storefront_cart_token');
    }

    private function snapshotPayload(Product $product, int $quantity, ?string $variantPreference, ?ProductVariation $variation = null): array
    {
        $image = null;
        if ($variation && $variation->image_url) {
            $image = $variation->image_url;
        } else {
            $image = $product->coverImageUrl();
        }

        $unitPrice = $this->resolveUnitPrice($product, $variation);

        return [
            'product_id' => $product->id,
            'variation_id' => $variation?->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'image_url' => $image,
            'supplier_code' => $product->supplier_code,
            'variant_preference' => $variantPreference,
            'variation_name' => $variation?->name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => round($unitPrice * $quantity, 2),
            'meta' => [
                'supplier_ref' => $product->supplier_ref,
                'supplier_url' => $product->url,
                'product_external_id' => $product->external_id,
                'variation_sku' => $variation?->sku,
            ],
        ];
    }

    private function resolveUnitPrice(Product $product, ?ProductVariation $variation = null): float
    {
        $price = $this->priceResolver->unitPrice($product, $variation);

        if ($price <= 0) {
            throw new RuntimeException('Este produto ainda nao possui preco local valido para compra.');
        }

        return $price;
    }

    private function assertPurchasable(Product $product, ?ProductVariation $variation = null): void
    {
        if (! $product->active) {
            throw new RuntimeException('Produto indisponivel no momento.');
        }

        // If a specific variation is selected, check its stock
        if ($variation) {
            if (! $variation->canSell()) {
                throw new RuntimeException('Esta variação está sem estoque no momento.');
            }
            $this->resolveUnitPrice($product, $variation);
            return;
        }

        $this->refreshStaleInventory($product);

        if ($product->latestInventory && ! $product->latestInventory->canSell()) {
            throw new RuntimeException('Estoque indisponivel para este item no momento.');
        }

        $this->resolveUnitPrice($product);
    }

    private function maxAllowedQuantity(Product $product, ?ProductVariation $variation = null): int
    {
        // Variation-level stock takes precedence
        if ($variation) {
            $stock = $variation->effectiveStock();

            return $stock !== null ? max(1, $stock) : 5;
        }

        $inventory = $product->latestInventory;

        if ($inventory && $inventory->quantity_observed !== null) {
            return max(1, $inventory->effectiveQuantity());
        }

        return 5;
    }

    private function normalizeVariantPreference(?string $variantPreference): ?string
    {
        $value = trim((string) $variantPreference);

        return $value !== '' ? Str::limit($value, 80, '') : null;
    }

    /**
     * Se o snapshot de inventário está desatualizado, consulta estoque em tempo real.
     */
    private function refreshStaleInventory(Product $product): void
    {
        $maxAge = (int) config('inventory.stale_after_minutes', 30);
        $inventory = $product->latestInventory;

        $isStale = ! $inventory
            || $inventory->created_at->lt(now()->subMinutes($maxAge));

        if (! $isStale) {
            return;
        }

        try {
            $snapshot = $this->stockService->syncProductInventory($product);
            if ($snapshot) {
                $product->setRelation('latestInventory', $snapshot);
            }
        } catch (\Throwable) {
            // Falha silenciosa — usa dados existentes
        }
    }
}
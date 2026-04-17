<?php

namespace App\Services\Pricing;

use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductVariation;

/**
 * Resolve preço final do produto para exibição e carrinho.
 *
 * Lógica de decisão:
 * 1. Se existir preço manual (source='manual') → usa SEM margem
 * 2. Se não → usa preço do fornecedor + margem configurável
 *
 * A margem é mantida zerada por padrão (MULTILOJA_MARGIN_PERCENT=0).
 * Configurável via .env ou admin.
 */
class PriceResolver
{
    /**
     * Retorna preços finais (com margem aplicada).
     *
     * @return array{pix: ?float, full: ?float, card: ?float, boleto: ?float, installments: ?int, installment_value: ?float, source: string}
     */
    public function resolve(Product $product): array
    {
        $product->loadMissing('latestPrice');
        $price = $product->latestPrice;

        if (! $price instanceof ProductPrice) {
            return $this->emptyResult();
        }

        // Preço manual: já é o preço final, sem margem adicional
        if ($price->source === 'manual') {
            return $this->formatResult($price, 1.0);
        }

        // Preço do fornecedor: aplica margem
        $margin = (float) config('commerce.margin_percent', 0);
        $multiplier = 1.0 + ($margin / 100);

        return $this->formatResult($price, $multiplier);
    }

    /**
     * Preço unitário principal para carrinho (PIX > full > card).
     */
    public function unitPrice(Product $product, ?ProductVariation $variation = null): float
    {
        $resolved = $variation
            ? $this->resolveForVariation($product, $variation)
            : $this->resolve($product);

        $price = $resolved['pix']
            ?: $resolved['full']
            ?: $resolved['card']
            ?: 0.0;

        return round($price, 2);
    }

    /**
     * Resolve prices for a specific variation.
     * If the variation has its own prices, they're used; otherwise fall back to product base prices.
     */
    public function resolveForVariation(Product $product, ProductVariation $variation): array
    {
        if ($variation->hasPriceOverride()) {
            return $this->formatVariationResult($variation);
        }

        return $this->resolve($product);
    }

    private function formatResult(ProductPrice $price, float $multiplier): array
    {
        return [
            'pix'               => $this->applyMargin($price->price_pix, $multiplier),
            'full'              => $this->applyMargin($price->price_full, $multiplier),
            'card'              => $this->applyMargin($price->price_card, $multiplier),
            'boleto'            => $this->applyMargin($price->price_boleto, $multiplier),
            'installments'      => $price->installments,
            'installment_value' => $this->applyMargin($price->installment_value, $multiplier),
            'source'            => $price->source ?? 'dom',
        ];
    }

    private function applyMargin(?float $value, float $multiplier): ?float
    {
        if ($value === null || (float) $value <= 0) {
            return null;
        }

        return round((float) $value * $multiplier, 2);
    }

    private function emptyResult(): array
    {
        return [
            'pix'               => null,
            'full'              => null,
            'card'              => null,
            'boleto'            => null,
            'installments'      => null,
            'installment_value' => null,
            'source'            => 'none',
        ];
    }

    private function formatVariationResult(ProductVariation $variation): array
    {
        $margin = (float) config('commerce.margin_percent', 0);
        $multiplier = 1.0 + ($margin / 100);

        return [
            'pix'               => $this->applyMargin($variation->price_pix ? (float) $variation->price_pix : null, $multiplier),
            'full'              => $this->applyMargin($variation->price_full ? (float) $variation->price_full : null, $multiplier),
            'card'              => $this->applyMargin($variation->price_card ? (float) $variation->price_card : null, $multiplier),
            'boleto'            => $this->applyMargin($variation->price_boleto ? (float) $variation->price_boleto : null, $multiplier),
            'installments'      => $variation->installments,
            'installment_value' => $this->applyMargin($variation->installment_value ? (float) $variation->installment_value : null, $multiplier),
            'source'            => 'variation',
        ];
    }
}

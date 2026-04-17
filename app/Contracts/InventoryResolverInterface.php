<?php

namespace App\Contracts;

use App\Models\Product;

/**
 * Resolve o estado de inventário de um produto com base em múltiplas fontes.
 */
interface InventoryResolverInterface
{
    /**
     * Avalia disponibilidade e confiança de estoque a partir dos sinais coletados.
     *
     * @param  array  $signals  Sinais brutos do extrator (CTA presente, texto de estoque, etc.)
     * @return array{available: bool, quantity: int|null, confidence: string, signals: array}
     */
    public function resolve(Product $product, array $signals): array;
}

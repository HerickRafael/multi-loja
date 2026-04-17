<?php

namespace App\Services\Inventory;

use App\Contracts\InventoryResolverInterface;
use App\Enums\StockConfidence;
use App\Models\Product;

/**
 * Motor de confiança de estoque.
 *
 * Avalia sinais extraídos do DOM/API e classifica o nível de confiança:
 *
 * HIGH   = confirmado por dado estruturado + CTA de compra + quantidade visível
 * MEDIUM = inferido por CTA de compra sem quantidade explícita
 * LOW    = sinais ausentes, conflitantes ou inconclusivos
 *
 * Regras de negócio:
 * - HIGH   → pode vender com safety buffer
 * - MEDIUM → pode vender com buffer maior + restrição de quantidade
 * - LOW    → NÃO vende (padrão configurável)
 */
class InventoryConfidenceEngine implements InventoryResolverInterface
{
    public function __construct(
        private readonly SafetyStockCalculator $safetyStockCalculator,
    ) {}

    public function resolve(Product $product, array $signals): array
    {
        $available        = false;
        $quantityObserved = null;
        $confidence       = StockConfidence::LOW;
        $reasons          = [];

        // ─── Sinais positivos (indica disponível) ─────────
        $hasBuyButton    = in_array('buy_button_present', $signals, true);
        $hasQtySelector  = in_array('qty_selector_present', $signals, true);
        $hasVisibleQty   = false;
        $visibleQty      = null;

        foreach ($signals as $signal) {
            if (str_starts_with($signal, 'visible_qty:')) {
                $hasVisibleQty = true;
                $visibleQty    = (int) str_replace('visible_qty:', '', $signal);
            }
        }

        // ─── Sinais negativos (indica indisponível) ──────
        $hasAviseMe     = in_array('avise_me_present', $signals, true);
        $hasAviseMeText = in_array('avise_me_text', $signals, true);

        // ─── Decisão ─────────────────────────────────────

        if ($hasAviseMe || $hasAviseMeText) {
            // CERTEZA de indisponibilidade: sinal forte e explícito
            $available  = false;
            $confidence = StockConfidence::HIGH;
            $reasons[]  = 'avise_me_detected';

        } elseif ($hasBuyButton && $hasVisibleQty && $visibleQty > 0) {
            // ALTA confiança: botão de compra + quantidade explícita
            $available        = true;
            $quantityObserved = $visibleQty;
            $confidence       = StockConfidence::HIGH;
            $reasons[]        = 'buy_button_with_qty';

        } elseif ($hasBuyButton && $hasQtySelector) {
            // MÉDIA confiança: botão de compra + seletor de quantidade
            $available  = true;
            $confidence = StockConfidence::MEDIUM;
            $reasons[]  = 'buy_button_with_selector';

        } elseif ($hasBuyButton) {
            // MÉDIA confiança: apenas botão de compra
            $available  = true;
            $confidence = StockConfidence::MEDIUM;
            $reasons[]  = 'buy_button_only';

        } else {
            // BAIXA confiança: nenhum sinal forte
            $available  = false;
            $confidence = StockConfidence::LOW;
            $reasons[]  = 'no_clear_signals';
        }

        return [
            'available'  => $available,
            'quantity'   => $quantityObserved,
            'confidence' => $confidence->value,
            'signals'    => $reasons,
        ];
    }

    /**
     * Calcula a quantidade segura para venda usando SafetyStockCalculator.
     * Fallback para buffer fixo se calculator não disponível.
     */
    public function safeQuantity(int $observed, StockConfidence $confidence, ?Product $product = null): int
    {
        if ($product !== null) {
            try {
                return $this->safetyStockCalculator->effectiveQuantity($product, $observed);
            } catch (\Throwable) {
                // Fallback para buffer fixo
            }
        }

        return max(0, (int) floor($observed * $confidence->safetyBufferMultiplier()));
    }
}

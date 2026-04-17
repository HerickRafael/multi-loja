<?php

namespace App\Services\Shipping;

use App\Models\IntegrationLog;
use App\Models\ShippingQuote;
use App\Models\Supplier;
use App\Services\CircuitBreaker\CircuitBreaker;
use App\Services\Supplier\SupplierAdapterManager;
use Illuminate\Support\Facades\Log;

/**
 * Comparador de frete: confronta o frete interno com o frete do fornecedor.
 *
 * REGRAS:
 * - O resultado do fornecedor NUNCA é usado para decidir checkout
 * - Serve apenas para auditoria, monitoramento e detecção de divergência
 * - Se desabilitado ou se o circuit breaker estiver aberto, não tenta
 */
class SupplierShippingComparator
{
    public function __construct(
        private readonly SupplierAdapterManager $adapters,
        private readonly CircuitBreaker $circuitBreaker,
    ) {}

    /**
     * Compara o frete interno com o do fornecedor (quando disponível).
     *
     * @param  array  $internalQuotes  Cotações do motor interno (autoritativo)
     * @param  string $supplierSlug    Slug do fornecedor
     * @param  string $zipCode         CEP de destino
     * @param  array  $items           Itens do carrinho
     * @return array{internal: array, supplier: array|null, divergence: array|null}
     */
    public function compare(array $internalQuotes, string $supplierSlug, string $zipCode, array $items): array
    {
        $result = [
            'internal'   => $internalQuotes,
            'supplier'   => null,
            'divergence' => null,
        ];

        // Verificar se comparação está habilitada
        if (! config('shipping.supplier_comparison.enabled', false)) {
            return $result;
        }

        $supplier = Supplier::where('slug', $supplierSlug)->first();
        if (! $supplier?->shipping_enabled) {
            return $result;
        }

        $serviceKey = "supplier:{$supplierSlug}:shipping";

        if (! $this->circuitBreaker->isAvailable($serviceKey)) {
            Log::info("[Shipping] Supplier shipping circuit breaker open", ['supplier' => $supplierSlug]);
            return $result;
        }

        try {
            $adapter = $this->adapters->adapter($supplierSlug);
            $supplierQuotes = $adapter->getShippingQuote($zipCode, $items);

            if ($supplierQuotes === null) {
                return $result;
            }

            $this->circuitBreaker->recordSuccess($serviceKey);
            $result['supplier'] = $supplierQuotes;

            // Persistir cotações do fornecedor
            foreach ($supplierQuotes as $q) {
                ShippingQuote::create([
                    'provider'        => "supplier:{$supplierSlug}",
                    'service_name'    => $q['service'],
                    'zip_destination' => $zipCode,
                    'zip_origin'      => '',
                    'price'           => $q['price'],
                    'delivery_days'   => $q['days'],
                    'success'         => true,
                ]);
            }

            // Calcular divergência
            $result['divergence'] = $this->calculateDivergence($internalQuotes, $supplierQuotes);

            if ($result['divergence'] !== null) {
                $threshold = config('shipping.supplier_comparison.divergence_threshold', 20);

                if (abs($result['divergence']['percent']) > $threshold) {
                    Log::warning("[Shipping] Significant divergence with supplier", [
                        'supplier'   => $supplierSlug,
                        'internal'   => $result['divergence']['internal_min'],
                        'supplier'   => $result['divergence']['supplier_min'],
                        'percent'    => $result['divergence']['percent'],
                    ]);
                }
            }
        } catch (\Throwable $e) {
            $this->circuitBreaker->recordFailure($serviceKey, $e->getMessage());

            Log::warning("[Shipping] Supplier shipping comparison failed", [
                'supplier' => $supplierSlug,
                'error'    => $e->getMessage(),
            ]);

            IntegrationLog::create([
                'supplier_id'      => $supplier->id,
                'integration_type' => 'shipping',
                'action'           => 'compare',
                'status'           => 'failure',
                'error_message'    => $e->getMessage(),
            ]);
        }

        return $result;
    }

    private function calculateDivergence(array $internal, array $supplier): ?array
    {
        $internalMin = min(array_column($internal, 'price')) ?: null;
        $supplierMin = min(array_column($supplier, 'price')) ?: null;

        if ($internalMin === null || $supplierMin === null || $internalMin == 0) {
            return null;
        }

        $percent = (($supplierMin - $internalMin) / $internalMin) * 100;

        return [
            'internal_min' => $internalMin,
            'supplier_min' => $supplierMin,
            'percent'      => round($percent, 2),
        ];
    }
}

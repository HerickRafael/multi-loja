<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingProviderInterface;
use App\Exceptions\ShippingProviderException;
use App\Models\IntegrationLog;
use App\Models\ShippingQuote;
use App\Services\CircuitBreaker\CircuitBreaker;
use Illuminate\Support\Facades\Log;

/**
 * Motor principal de frete — autoritativo para o checkout.
 *
 * Lógica de decisão:
 * 1. Tenta o provider primário (e.g. Frenet)
 * 2. Se falhar → tenta fallbacks na ordem configurada
 * 3. Se TODOS falharem → retorna erro (checkout bloqueado)
 *
 * O frete do fornecedor NUNCA está nesta cadeia de decisão.
 * Ele é tratado separadamente pelo SupplierShippingComparator.
 */
class ShippingEngine
{
    /** @var array<string, ShippingProviderInterface> */
    private array $providers = [];

    public function __construct(
        private readonly CircuitBreaker $circuitBreaker,
    ) {}

    public function registerProvider(ShippingProviderInterface $provider): void
    {
        $this->providers[$provider->getName()] = $provider;
    }

    /**
     * Calcula cotações de frete usando o sistema interno (own-first).
     *
     * @param  string  $zipDestination  CEP destino
     * @param  array   $items           Itens do carrinho
     * @return array{quotes: array, provider: string}
     *
     * @throws ShippingProviderException se todos os providers falharem
     */
    public function quote(string $zipDestination, array $items): array
    {
        $zipOrigin     = config('shipping.providers.' . config('shipping.primary_provider') . '.seller_cep', '11450240');
        $fallbackOrder = config('shipping.fallback_order', ['frenet', 'correios']);
        $errors        = [];

        foreach ($fallbackOrder as $providerName) {
            if (! isset($this->providers[$providerName])) {
                continue;
            }

            $provider   = $this->providers[$providerName];
            $serviceKey = "shipping:{$providerName}";

            // Skip providers that declare themselves unavailable (e.g. missing credentials)
            if (! $provider->isAvailable()) {
                $errors[$providerName] = 'Provider not available (missing config)';
                continue;
            }

            // Circuit breaker protege contra chamadas repetidas a providers quebrados
            if (! $this->circuitBreaker->isAvailable($serviceKey)) {
                $errors[$providerName] = 'Circuit breaker open';
                continue;
            }

            $startTime = microtime(true);

            try {
                $quotes = $provider->quote($zipDestination, $items, $zipOrigin);
                $elapsedMs = (int) ((microtime(true) - $startTime) * 1000);

                $this->circuitBreaker->recordSuccess($serviceKey);

                // Aplicar frete grátis se elegível
                $quotes = $this->applyFreeShipping($quotes, $items, $providerName);

                // Persistir cotações para auditoria
                $this->persistQuotes($providerName, $quotes, $zipDestination, $zipOrigin, $elapsedMs);

                $this->logIntegration($providerName, 'quote', 'success', $elapsedMs);

                return [
                    'quotes'   => $quotes,
                    'provider' => $providerName,
                ];
            } catch (\Throwable $e) {
                $elapsedMs = (int) ((microtime(true) - $startTime) * 1000);

                if ($this->shouldTripCircuitBreaker($providerName, $e)) {
                    $this->circuitBreaker->recordFailure($serviceKey, $e->getMessage());
                }
                $this->logIntegration($providerName, 'quote', 'failure', $elapsedMs, $e->getMessage());

                $errors[$providerName] = $e->getMessage();

                Log::warning("[Shipping] Provider {$providerName} failed", [
                    'error' => $e->getMessage(),
                    'zip'   => $zipDestination,
                ]);
            }
        }

        // TODOS os providers falharam → checkout deve ser bloqueado
        throw new ShippingProviderException(
            'All shipping providers failed: ' . json_encode($errors),
            'all',
        );
    }

    private function shouldTripCircuitBreaker(string $providerName, \Throwable $error): bool
    {
        // Regras de negocio por item/cep não indicam indisponibilidade do provider.
        if ($error instanceof ShippingProviderException) {
            $message = mb_strtolower($error->getMessage());

            $businessFailures = [
                'nenhuma opção de frete disponível',
                'nenhum produto com id do fornecedor encontrado',
                'cep de destino inválido',
                'invalid destination zip code',
                'carrinho não possui peso suficiente',
            ];

            foreach ($businessFailures as $needle) {
                if (str_contains($message, $needle)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Aplica frete grátis conforme regras de negócio.
     */
    private function applyFreeShipping(array $quotes, array $items, string $providerName): array
    {
        // Quando a cotação veio do fornecedor (Litoral), respeitamos o valor retornado por ele.
        if ($providerName === 'litoral') {
            return $quotes;
        }

        $freeConfig = config('shipping.free_shipping');

        if (! ($freeConfig['enabled'] ?? false)) {
            return $quotes;
        }

        $totalPrice = array_sum(array_map(
            fn ($item) => ($item['price'] ?? 0) * ($item['quantity'] ?? 1),
            $items,
        ));

        if ($totalPrice < ($freeConfig['min_amount'] ?? PHP_FLOAT_MAX)) {
            return $quotes;
        }

        $freeServices = array_map('strtoupper', $freeConfig['service_codes'] ?? []);

        return array_map(function ($quote) use ($freeServices) {
            if (in_array(strtoupper($quote['service']), $freeServices, true)) {
                $quote['price']   = 0.0;
                $quote['is_free'] = true;
            }
            return $quote;
        }, $quotes);
    }

    private function persistQuotes(string $provider, array $quotes, string $zipDest, string $zipOrigin, int $elapsedMs): void
    {
        foreach ($quotes as $q) {
            ShippingQuote::create([
                'provider'         => $provider,
                'service_name'     => $q['service'],
                'zip_destination'  => $zipDest,
                'zip_origin'       => $zipOrigin,
                'price'            => $q['price'],
                'delivery_days'    => $q['days'],
                'is_free'          => $q['is_free'] ?? false,
                'success'          => true,
                'response_time_ms' => $elapsedMs,
            ]);
        }
    }

    private function logIntegration(string $provider, string $action, string $status, int $ms, ?string $error = null): void
    {
        IntegrationLog::create([
            'integration_type' => 'shipping',
            'action'           => $action,
            'status'           => $status,
            'response_time_ms' => $ms,
            'error_message'    => $error,
            'context'          => ['provider' => $provider],
        ]);
    }
}

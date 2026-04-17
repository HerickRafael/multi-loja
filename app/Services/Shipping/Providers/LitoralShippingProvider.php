<?php

namespace App\Services\Shipping\Providers;

use App\Contracts\ShippingProviderInterface;
use App\Exceptions\ShippingProviderException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Provider de frete via API da Litoral Moda Íntima (Livexa).
 *
 * Fluxo:
 * 1. Obtém sessão (PHPSESSID) visitando uma página qualquer
 * 2. Adiciona os itens do carrinho via carrinhograde
 * 3. Consulta frete em /ajax/checkout/frete.php
 */
class LitoralShippingProvider implements ShippingProviderInterface
{
    private string $baseUrl;

    public function getName(): string
    {
        return 'litoral';
    }

    public function isAvailable(): bool
    {
        return (bool) config('shipping.providers.litoral.enabled', false);
    }

    public function quote(string $zipDestination, array $items, string $zipOrigin): array
    {
        $this->baseUrl = rtrim(config('shipping.providers.litoral.base_url', 'https://www.litoralmodaintima.com.br'), '/');
        $timeout = (int) config('shipping.providers.litoral.timeout', 10);

        $zipDestination = preg_replace('/\D/', '', $zipDestination);
        if (strlen($zipDestination) !== 8) {
            throw new ShippingProviderException('CEP de destino inválido', 'litoral');
        }

        // Build cart items (supplier_product_id + first variant info)
        $cartItems = $this->resolveCartItems($items);
        if (empty($cartItems)) {
            throw new ShippingProviderException('Nenhum produto com ID do fornecedor encontrado', 'litoral');
        }

        // Check cache first
        $cacheKey = $this->buildCacheKey($zipDestination, $cartItems);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! $this->hasInconsistentZeroQuotes($cached)) {
            return $cached;
        }

        // 1. Start session
        $cookieJar = new \GuzzleHttp\Cookie\CookieJar();

        $firstItem = $cartItems[0];
        $productUrl = "{$this->baseUrl}/produto/{$firstItem['product_id']}-x";

        try {
            Http::timeout($timeout)
                ->withOptions(['cookies' => $cookieJar])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Multiloja/1.0)'])
                ->get($productUrl);
        } catch (\Throwable $e) {
            throw new ShippingProviderException("Litoral session failed: {$e->getMessage()}", 'litoral');
        }

        // 2. Add items to cart (strict mode: all items must be added)
        $addedCount = 0;
        $addErrors = [];

        foreach ($cartItems as $cartItem) {
            try {
                $this->addToCart($cookieJar, $cartItem, $timeout);
                $addedCount++;
            } catch (\Throwable $e) {
                $addErrors[] = [
                    'product_id' => $cartItem['product_id'],
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($addedCount === 0 || $addedCount < count($cartItems)) {
            throw new ShippingProviderException(
                'Litoral cart build failed: itens nao foram adicionados corretamente',
                'litoral',
            );
        }

        // 3. Query shipping
        $quotes = $this->queryShipping($cookieJar, $zipDestination, $timeout);

        // Cache for 30 minutes
        Cache::put($cacheKey, $quotes, now()->addMinutes(30));

        return $quotes;
    }

    private function resolveCartItems(array $items): array
    {
        $cartItems = [];

        foreach ($items as $item) {
            $productId = $item['supplier_product_id'] ?? null;
            if (! $productId) {
                continue;
            }

            $optionId = $item['supplier_option_id'] ?? '';
            $sizeId   = $item['supplier_size_id'] ?? '2';

            // When option_id is missing, fetch it from the product page
            if ($optionId === '') {
                $grade = $this->fetchProductGrade($productId);
                if ($grade) {
                    $optionId = $grade['option_id'];
                    $sizeId   = $grade['size_id'];
                }
            }

            if ($optionId === '') {
                Log::warning('[LitoralShipping] No option_id for product, skipping', ['product_id' => $productId]);
                continue;
            }

            $cartItems[] = [
                'product_id' => $productId,
                'option_id'  => $optionId,
                'size_id'    => $sizeId,
                'quantity'   => max(1, (int) ($item['quantity'] ?? 1)),
            ];
        }

        $maxItems = max(1, (int) config('shipping.providers.litoral.max_items_for_quote', 3));

        if (count($cartItems) > $maxItems) {
            Log::info('[LitoralShipping] Truncating cart items for quote latency control', [
                'original_count' => count($cartItems),
                'used_count' => $maxItems,
            ]);
        }

        return array_slice($cartItems, 0, $maxItems);
    }

    /**
     * Fetch the first available option_id/size_id from the Litoral product page.
     * The page embeds JSON with "opcao":{"id":"..."} and "tamanho":{"id":"..."}.
     */
    private function fetchProductGrade(string $productId): ?array
    {
        $cacheKey = "litoral_grade:{$productId}";
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached ?: null;
        }

        try {
            $url = "{$this->baseUrl}/produto/{$productId}-x";
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; Multiloja/1.0)'])
                ->get($url);

            $html = $response->body();

            if (preg_match('/"opcao":\{"id":"(\d+)".*?"tamanho":\{"id":"(\d+)"/', $html, $matches)) {
                $grade = [
                    'option_id' => $matches[1],
                    'size_id'   => $matches[2],
                ];
                Cache::put($cacheKey, $grade, now()->addHours(24));
                return $grade;
            }
        } catch (\Throwable $e) {
            Log::warning('[LitoralShipping] Failed to fetch product grade', [
                'product_id' => $productId,
                'error'      => $e->getMessage(),
            ]);
        }

        Cache::put($cacheKey, false, now()->addHours(1));
        return null;
    }

    private function addToCart(\GuzzleHttp\Cookie\CookieJar $cookieJar, array $cartItem, int $timeout): void
    {
        $url = "{$this->baseUrl}/ajax/produto.php?act=carrinhograde&produto={$cartItem['product_id']}";

        $optionId = $cartItem['option_id'];
        $sizeId = $cartItem['size_id'];
        $quantity = $cartItem['quantity'];

        // The Livexa platform uses grade[option_id][size_id] = quantity
        $body = "grade%5B{$optionId}%5D%5B{$sizeId}%5D={$quantity}";

        try {
            $response = Http::timeout($timeout)
                ->withOptions(['cookies' => $cookieJar])
                ->withHeaders([
                    'User-Agent'       => 'Mozilla/5.0 (compatible; Multiloja/1.0)',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Content-Type'     => 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Referer'          => "{$this->baseUrl}/produto/{$cartItem['product_id']}-x",
                ])
                ->withBody($body, 'application/x-www-form-urlencoded')
                ->post($url);

            if (! $response->successful()) {
                throw new ShippingProviderException(
                    "Litoral add-to-cart HTTP {$response->status()}",
                    'litoral',
                );
            }

            $data = $response->json();

            if (! is_array($data)) {
                throw new ShippingProviderException('Litoral add-to-cart invalid response', 'litoral');
            }

            $rawMessage = $data['message'] ?? $data['data'] ?? '';
            if (is_array($rawMessage)) {
                $rawMessage = json_encode($rawMessage);
            }

            $message = mb_strtolower((string) $rawMessage);
            if (str_contains($message, 'erro') || str_contains($message, 'nao foi possivel') || str_contains($message, 'não foi possível')) {
                throw new ShippingProviderException(
                    'Litoral add-to-cart rejected product',
                    'litoral',
                );
            }

        } catch (\Throwable $e) {
            Log::warning('[LitoralShipping] Add to cart failed', [
                'product_id' => $cartItem['product_id'],
                'error'      => $e->getMessage(),
            ]);

            if ($e instanceof ShippingProviderException) {
                throw $e;
            }

            throw new ShippingProviderException(
                "Litoral add-to-cart failed: {$e->getMessage()}",
                'litoral',
                previous: $e,
            );
        }
    }

    private function queryShipping(\GuzzleHttp\Cookie\CookieJar $cookieJar, string $zipDestination, int $timeout): array
    {
        $url = "{$this->baseUrl}/ajax/checkout/frete.php";

        try {
            $response = Http::timeout($timeout)
                ->withOptions(['cookies' => $cookieJar])
                ->withHeaders([
                    'User-Agent'       => 'Mozilla/5.0 (compatible; Multiloja/1.0)',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Content-Type'     => 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Referer'          => "{$this->baseUrl}/compra/carrinho",
                ])
                ->asForm()
                ->post($url, [
                    'act'        => 'listar',
                    'cep'        => $zipDestination,
                    'codigoPais' => 'BR',
                ]);

            $data = $response->json();

            if (isset($data['error']) && $data['error']) {
                throw new ShippingProviderException(
                    'Litoral frete error: ' . ($data['message'] ?? 'Unknown'),
                    'litoral',
                );
            }

            if (! isset($data['data']) || ! is_array($data['data'])) {
                throw new ShippingProviderException('Litoral frete: resposta inválida', 'litoral');
            }

            return $this->parseQuotes($data['data']);
        } catch (ShippingProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new ShippingProviderException("Litoral frete request failed: {$e->getMessage()}", 'litoral');
        }
    }

    private function parseQuotes(array $options): array
    {
        $quotes = [];

        foreach ($options as $option) {
            if (! ($option['disponivel'] ?? false)) {
                continue;
            }

            $valor = (float) ($option['valor'] ?? 0);
            $valorCalculado = (float) ($option['valorCalculado'] ?? 0);
            $desconto = (float) ($option['desconto'] ?? 0);
            $combinar = ($option['combinar'] ?? '0') === '1';
            $serviceName = (string) ($option['nome'] ?? 'Desconhecido');
            $serviceNameLower = mb_strtolower($serviceName);
            $isExplicitFree = str_contains($serviceNameLower, 'gratis') || str_contains($serviceNameLower, 'grátis');
            $isPromotionalFree = $valor === 0.0 && $valorCalculado > 0 && $desconto >= $valorCalculado;

            if ($combinar || $valor < 0) {
                continue; // Skip "a combinar" and invalid negative values
            }

            // Proteção: PAC/Sedex zerados sem indicação de promoção costumam indicar resposta inconsistente.
            if ($valor == 0.0 && ! $isExplicitFree && ! $isPromotionalFree) {
                Log::warning('[LitoralShipping] Zero-price quote discarded as inconsistent', [
                    'service' => $serviceName,
                    'raw_option' => $option,
                ]);

                continue;
            }

            $quotes[] = [
                'service' => $serviceName,
                'price'   => $valor,
                'days'    => (int) ($option['prazo'] ?? 0),
                'is_free' => $valor == 0,
            ];
        }

        if (empty($quotes)) {
            throw new ShippingProviderException('Nenhuma opção de frete disponível', 'litoral');
        }

        return $quotes;
    }

    private function buildCacheKey(string $zip, array $cartItems): string
    {
        $itemsKey = collect($cartItems)
            ->map(fn ($i) => "{$i['product_id']}:{$i['option_id']}:{$i['size_id']}:{$i['quantity']}")
            ->sort()
            ->implode('|');

        return "litoral_shipping:v2:{$zip}:" . md5($itemsKey);
    }

    private function hasInconsistentZeroQuotes(array $quotes): bool
    {
        foreach ($quotes as $quote) {
            $price = (float) ($quote['price'] ?? 0);
            $serviceName = mb_strtolower((string) ($quote['service'] ?? ''));
            $isExplicitFree = str_contains($serviceName, 'gratis') || str_contains($serviceName, 'grátis');
            $isMarkedFree = (bool) ($quote['is_free'] ?? false);

            if ($price === 0.0 && ! $isExplicitFree && ! $isMarkedFree) {
                return true;
            }
        }

        return false;
    }
}
